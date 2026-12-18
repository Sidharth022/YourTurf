<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Turf;
use App\Models\TurfPricingRule;
use App\Models\TurfSlotBlock;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SlotAvailabilityService
{
    /**
     * Release any held bookings whose temporary payment hold window has expired.
     */
    public function releaseExpiredHolds(?int $turfId = null): int
    {
        return DB::transaction(function () use ($turfId): int {
            $query = Booking::query()
                ->where('status', 'held')
                ->whereNotNull('hold_expires_at')
                ->where('hold_expires_at', '<=', now());

            if ($turfId !== null) {
                $query->where('turf_id', $turfId);
            }

            $expiredIds = $query->pluck('id');
            if ($expiredIds->isEmpty()) {
                return 0;
            }

            Booking::whereIn('id', $expiredIds)->update([
                'status' => 'expired',
                'payment_status' => 'unpaid',
            ]);

            BookingSlot::whereIn('booking_id', $expiredIds)->update([
                'status' => 'released',
                'lock_key' => null,
            ]);

            return $expiredIds->count();
        });
    }

    /**
     * Determine whether the turf operates on a specific date and resolve exact start/end Carbon bounds.
     *
     * @return array{is_open: bool, is_overnight: bool, start: ?Carbon, end: ?Carbon, reason: ?string}
     */
    public function resolveOperatingWindowForDate(Turf $turf, Carbon $date): array
    {
        $dateStr = $date->toDateString();

        // Check custom holiday / maintenance dates saved on the turf
        foreach (($turf->closed_dates ?? []) as $closed) {
            if (($closed['date'] ?? null) === $dateStr) {
                return [
                    'is_open' => false,
                    'is_overnight' => false,
                    'start' => null,
                    'end' => null,
                    'reason' => $closed['reason'] ?? 'Closed / Maintenance',
                ];
            }
        }

        // Check full-day owner slot blocks for this turf
        $fullDayBlock = TurfSlotBlock::query()
            ->where('turf_id', $turf->id)
            ->whereNull('ground_id')
            ->where('block_date', $dateStr)
            ->where('is_full_day', true)
            ->first();

        if ($fullDayBlock) {
            return [
                'is_open' => false,
                'is_overnight' => false,
                'start' => null,
                'end' => null,
                'reason' => $fullDayBlock->reason ?: 'Blocked by Owner',
            ];
        }

        if ($turf->open_247) {
            $start = $date->copy()->startOfDay();
            $end = $start->copy()->addDay();

            return [
                'is_open' => true,
                'is_overnight' => false,
                'start' => $start,
                'end' => $end,
                'reason' => null,
            ];
        }

        $dayKey = strtolower($date->format('l'));
        $weekly = $turf->weekly_hours ?? Turf::defaultWeeklyHours();
        $dayConfig = $weekly[$dayKey] ?? ['open' => '06:00', 'close' => '24:00', 'is_closed' => false];

        if (! empty($dayConfig['is_closed'])) {
            return [
                'is_open' => false,
                'is_overnight' => false,
                'start' => null,
                'end' => null,
                'reason' => 'Weekly Off',
            ];
        }

        $openStr = Turf::normalizeClockTime($dayConfig['open'] ?? null, '06:00');
        $closeStr = Turf::normalizeClockTime($dayConfig['close'] ?? null, '24:00');

        $start = $date->copy()->setTimeFromTimeString($openStr);
        $isOvernight = false;

        if ($closeStr === '24:00') {
            $end = $date->copy()->addDay()->startOfDay();
        } else {
            $end = $date->copy()->setTimeFromTimeString($closeStr);
            if ($end->lte($start)) {
                // Close time rolls into early morning of the next day (e.g. 18:00 -> 02:00)
                $end->addDay();
                $isOvernight = true;
            }
        }

        return [
            'is_open' => true,
            'is_overnight' => $isOvernight,
            'start' => $start,
            'end' => $end,
            'reason' => null,
        ];
    }

    /**
     * Return date-level availability matrix for the calendar UI across booking window.
     *
     * @return array<int, array{date: string, day_label: string, num: string, month: string, status: string, reason: ?string}>
     */
    public function getCalendarAvailability(Turf $turf, int $days = 30): array
    {
        $maxDays = min(max(7, (int) ($turf->max_advance_days ?: 30)), $days);
        $today = now()->startOfDay();
        $calendar = [];

        for ($i = 0; $i < $maxDays; $i++) {
            $d = $today->copy()->addDays($i);
            $window = $this->resolveOperatingWindowForDate($turf, $d);

            $calendar[] = [
                'date' => $d->toDateString(),
                'day_label' => $d->format('D'),
                'num' => $d->format('d'),
                'month' => $d->format('M'),
                'is_weekend' => $d->isWeekend(),
                'status' => $window['is_open'] ? 'open' : 'closed',
                'reason' => $window['reason'],
            ];
        }

        return $calendar;
    }

    /**
     * Build the real-time 30-minute slot availability & dynamic pricing grid for a given service date.
     *
     * @return array{
     *   date: string,
     *   is_open: bool,
     *   is_overnight: bool,
     *   closed_reason: ?string,
     *   slots: array<int, array<string, mixed>>
     * }
     */
    public function getSlotsForDate(
        Turf $turf,
        Carbon $date,
        ?int $groundId = null,
        ?int $ignoreHoldBookingId = null,
        bool $allowPast = false,
        bool $purgeExpired = false
    ): array {
        if ($purgeExpired) {
            $this->releaseExpiredHolds($turf->id);
        }

        $window = $this->resolveOperatingWindowForDate($turf, $date);
        if (! $window['is_open'] || ! $window['start'] || ! $window['end']) {
            return [
                'date' => $date->toDateString(),
                'is_open' => false,
                'is_overnight' => false,
                'closed_reason' => $window['reason'] ?? 'Closed',
                'slots' => [],
            ];
        }

        $windowStart = $window['start'];
        $windowEnd = $window['end'];

        $rules = $turf->pricingRules()->where('is_active', true)->get();

        // Active booked & non-expired held slots overlapping this operating window (read-only safe)
        $occupiedSlots = BookingSlot::query()
            ->where('turf_id', $turf->id)
            ->where(function ($q) {
                $q->where('status', 'booked')
                    ->orWhere(function ($sub) {
                        $sub->where('status', 'held')
                            ->whereHas('booking', function ($b) {
                                $b->where('status', 'held')
                                    ->where(fn ($exp) => $exp->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now()));
                            });
                    });
            })
            ->where('slot_start_at', '<', $windowEnd)
            ->where('slot_end_at', '>', $windowStart)
            ->when($groundId, function ($q) use ($groundId) {
                $q->where(function ($sub) use ($groundId) {
                    $sub->whereNull('ground_id')->orWhere('ground_id', $groundId);
                });
            })
            ->get();

        // Active manual owner blocks overlapping this window
        $blocks = TurfSlotBlock::query()
            ->where('turf_id', $turf->id)
            ->where('starts_at', '<', $windowEnd)
            ->where('ends_at', '>', $windowStart)
            ->when($groundId, function ($q) use ($groundId) {
                $q->where(function ($sub) use ($groundId) {
                    $sub->whereNull('ground_id')->orWhere('ground_id', $groundId);
                });
            })
            ->get();

        $cursor = $windowStart->copy();
        $now = now();
        $interval = $turf->slotIntervalMinutes();
        $slots = [];

        while ($cursor->lt($windowEnd)) {
            $slotEnd = $cursor->copy()->addMinutes($interval);
            if ($slotEnd->gt($windowEnd)) {
                break;
            }

            $key = $cursor->format('Y-m-d H:i');
            $isNextDay = ! $cursor->isSameDay($date);
            $startLabel = $cursor->format('H:i');
            $endLabel = ($slotEnd->format('H:i') === '00:00' && ! $slotEnd->isSameDay($cursor))
                ? '24:00'
                : $slotEnd->format('H:i');

            $displayStart = $cursor->format('g:i A');
            $displayEnd = ($slotEnd->format('H:i') === '00:00' && ! $slotEnd->isSameDay($cursor))
                ? '12:00 AM'
                : $slotEnd->format('g:i A');

            $pricing = $this->resolveBlockRate($turf, $cursor, $interval, $rules);

            $status = 'available';
            $statusReason = null;

            $matchingBlock = $blocks->first(function (TurfSlotBlock $block) use ($cursor, $slotEnd) {
                return $block->is_full_day
                    || ($cursor->lt($block->ends_at) && $slotEnd->gt($block->starts_at));
            });

            $overlappingSlots = $occupiedSlots->filter(
                fn (BookingSlot $s) => $cursor->lt($s->slot_end_at) && $slotEnd->gt($s->slot_start_at)
            );

            if (! $allowPast && $cursor->lte($now)) {
                $status = 'past';
                $statusReason = 'Elapsed';
            } elseif ($matchingBlock) {
                $status = 'blocked';
                $statusReason = $matchingBlock->reason ?: 'Blocked by Owner';
            } elseif ($overlappingSlots->isNotEmpty()) {
                $onlyMine = $ignoreHoldBookingId
                    && $overlappingSlots->every(fn (BookingSlot $s) => (int) $s->booking_id === $ignoreHoldBookingId);

                if ($onlyMine) {
                    $status = 'selected';
                } elseif ($overlappingSlots->contains(fn (BookingSlot $s) => $s->status === 'booked')) {
                    $status = 'booked';
                    $statusReason = 'Reserved';
                } else {
                    $status = 'held';
                    $statusReason = 'Held during checkout';
                }
            }

            $slots[] = [
                'slot_key' => $key,
                'slot_date' => $cursor->toDateString(),
                'start_time' => $startLabel,
                'end_time' => $endLabel,
                'label' => $displayStart . ' – ' . $displayEnd . ($isNextDay ? ' (+1d)' : ''),
                'short_label' => $displayStart,
                'is_next_day' => $isNextDay,
                'duration_minutes' => $interval,
                'rate' => $pricing['rate'],
                'rate_tier' => $pricing['label'],
                'status' => $status,
                'reason' => $statusReason,
                'is_selectable' => in_array($status, ['available', 'selected'], true),
            ];

            $cursor->addMinutes($interval);
        }

        return [
            'date' => $date->toDateString(),
            'is_open' => true,
            'is_overnight' => $window['is_overnight'],
            'closed_reason' => null,
            'slot_interval_minutes' => $interval,
            'slot_duration_label' => Turf::formatMinutesLabel($interval),
            'slots' => $slots,
        ];
    }

    /**
     * Resolve cumulative rate for a slot of any owner-configured duration (30m, 60m, 90m, 120m, etc.)
     * by summing each 30-minute pricing segment cleanly.
     *
     * @param  Collection<int, TurfPricingRule>  $rules
     * @return array{rate: float, label: string}
     */
    public function resolveBlockRate(Turf $turf, Carbon $slotStartAt, int $intervalMinutes, Collection $rules): array
    {
        $steps = max(1, (int) ceil($intervalMinutes / 30));
        $subCursor = $slotStartAt->copy();
        $totalRate = 0.0;
        $labels = [];

        for ($i = 0; $i < $steps; $i++) {
            $segment = $this->resolveSlotRate($turf, $subCursor, $rules);
            $segmentWeight = ($i === $steps - 1 && $intervalMinutes % 30 !== 0)
                ? (($intervalMinutes % 30) / 30)
                : 1.0;

            $totalRate += $segment['rate'] * $segmentWeight;
            $labels[] = $segment['label'];
            $subCursor->addMinutes(30);
        }

        $uniqueLabels = array_values(array_unique($labels));

        return [
            'rate' => round($totalRate, 2),
            'label' => count($uniqueLabels) === 1 ? $uniqueLabels[0] : implode(' + ', $uniqueLabels),
        ];
    }

    /**
     * Resolve exact 30-min slot price based on priority pricing rules or turf base/peak/weekend rates.
     *
     * @param  Collection<int, TurfPricingRule>  $rules
     * @return array{rate: float, label: string}
     */
    public function resolveSlotRate(Turf $turf, Carbon $slotStartAt, Collection $rules): array
    {
        $isWeekend = $slotStartAt->isWeekend();
        $timeStr = $slotStartAt->format('H:i');

        foreach ($rules as $rule) {
            if ($rule->day_type === 'weekday' && $isWeekend) {
                continue;
            }
            if ($rule->day_type === 'weekend' && ! $isWeekend) {
                continue;
            }

            if ($this->isTimeInRange($timeStr, $rule->start_time, $rule->end_time)) {
                return [
                    'rate' => (float) $rule->rate_30min,
                    'label' => $rule->name,
                ];
            }
        }

        $hour = (int) $slotStartAt->format('G');
        $peakStart = (int) ($turf->peak_start_hour ?? 18);
        $peakEnd = (int) ($turf->peak_end_hour ?? 22);

        $inPeak = $peakEnd <= $peakStart
            ? ($hour >= $peakStart || $hour < $peakEnd)
            : ($hour >= $peakStart && $hour < $peakEnd);

        if ($inPeak && (float) $turf->peak_rate_30min > 0) {
            return [
                'rate' => (float) $turf->peak_rate_30min,
                'label' => 'Peak Hour',
            ];
        }

        if ($isWeekend && (float) $turf->weekend_rate_30min > 0) {
            return [
                'rate' => (float) $turf->weekend_rate_30min,
                'label' => 'Weekend Rate',
            ];
        }

        return [
            'rate' => (float) $turf->base_rate_30min,
            'label' => 'Standard Rate',
        ];
    }

    protected function isTimeInRange(string $time, string $start, string $end): bool
    {
        if ($end === '24:00') {
            return $time >= $start;
        }

        if ($end <= $start) {
            // Overnight range (e.g. 22:00 to 03:00)
            return $time >= $start || $time < $end;
        }

        return $time >= $start && $time < $end;
    }
}
