<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\BookingPayment;
use App\Models\BookingSlot;
use App\Models\CommunicationLog;
use App\Models\Coupon;
use App\Models\Ground;
use App\Models\Owner;
use App\Models\Turf;
use App\Models\TurfAddon;
use App\Models\TurfCategory;
use App\Models\User;
use App\Services\MailNotificationService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        protected SlotAvailabilityService $availability,
        protected PaymentService $paymentService,
        protected ?MailNotificationService $mails = null
    ) {
        $this->mails ??= app(MailNotificationService::class);
    }

    /**
     * Step 1 + 2: Create a temporary locked Booking Hold across selected consecutive 30-min slots.
     *
     * @throws ValidationException
     */
    public function createHoldBooking(Turf $turf, User $customer, array $data): Booking
    {
        return $this->reserveSlots(
            turf: $turf,
            customer: $customer,
            data: $data,
            isManual: false
        );
    }

    /**
     * Owner-panel manual booking creation using the same lock & pricing engine.
     *
     * @throws ValidationException
     */
    public function createManualBooking(Owner $owner, array $data): Booking
    {
        $turf = $owner->turfs()->findOrFail((int) $data['turf_id']);

        $booking = $this->reserveSlots(
            turf: $turf,
            customer: null,
            data: $data,
            isManual: true
        );

        // Apply optional manual booking add-ons & mark offline payment if requested
        $booking = $this->updateAddonsAndDetails($booking, $data, enforceHoldWindow: false);

        $mode = $data['manual_payment_status'] ?? 'paid_offline';
        $method = $data['manual_payment_method'] ?? 'offline_cash';
        $requestedStatus = $data['status'] ?? null;

        $saved = DB::transaction(function () use ($booking, $mode, $method, $requestedStatus): Booking {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            $paidAmount = match ($mode) {
                'paid_offline' => (float) $booking->total_amount,
                'partial_offline' => round((float) $booking->total_amount * 0.5, 2),
                default => 0.0,
            };

            $balance = max(0, round((float) $booking->total_amount - $paidAmount, 2));
            $paymentStatus = $paidAmount >= (float) $booking->total_amount && $booking->total_amount > 0
                ? 'paid'
                : ($paidAmount > 0 ? 'partially_paid' : 'unpaid');

            $booking->update([
                'status' => $requestedStatus ?: ($paidAmount > 0 ? 'confirmed' : 'pending'),
                'payment_option' => 'offline_turf',
                'payment_status' => $paymentStatus,
                'paid_amount' => $paidAmount,
                'balance_amount' => $balance,
                'hold_expires_at' => null,
                'confirmed_at' => $paidAmount > 0 ? now() : null,
            ]);

            $booking->slots()->update(['status' => 'booked']);

            if ($paidAmount > 0) {
                BookingPayment::create([
                    'booking_id' => $booking->id,
                    'owner_id' => $booking->owner_id,
                    'user_id' => $booking->user_id,
                    'payment_reference' => $this->nextPaymentReference(),
                    'amount' => $paidAmount,
                    'method' => $method,
                    'payment_kind' => $balance > 0 ? 'advance' : 'full',
                    'status' => 'paid',
                    'paid_at' => now(),
                    'notes' => 'Walk-in / manual booking payment recorded by Owner',
                ]);
            }

            activity_log('booking.manual_created', "Owner created manual booking {$booking->booking_reference}", $booking, $booking->owner_id);

            return $booking->fresh(['slots', 'addons', 'payments', 'turf', 'ground']);
        });

        $this->mails->sendBookingLifecycle($saved, $saved->status === 'confirmed' ? 'confirmed' : 'pending');

        return $saved;
    }

    /**
     * Shared atomic pessimistic + unique-key reservation logic preventing double bookings.
     *
     * @throws ValidationException
     */
    protected function reserveSlots(Turf $turf, ?User $customer, array $data, bool $isManual): Booking
    {
        $bookingDate = Carbon::parse($data['booking_date'])->startOfDay();
        $groundId = ! empty($data['ground_id']) ? (int) $data['ground_id'] : null;

        if ($groundId) {
            Ground::where('turf_id', $turf->id)->findOrFail($groundId);
        }

        $slotKeys = array_values(array_unique(array_filter((array) ($data['slot_keys'] ?? []))));
        if (empty($slotKeys)) {
            throw ValidationException::withMessages(['slot_keys' => 'Please select at least one 30-minute time slot.']);
        }

        sort($slotKeys);

        return DB::transaction(function () use ($turf, $customer, $data, $bookingDate, $groundId, $slotKeys, $isManual): Booking {
            // Lock venue row to serialize overlapping slot holds/bookings cleanly
            $lockedTurf = Turf::where('id', $turf->id)->lockForUpdate()->firstOrFail();

            $this->availability->releaseExpiredHolds($lockedTurf->id);

            $availability = $this->availability->getSlotsForDate(
                turf: $lockedTurf,
                date: $bookingDate,
                groundId: $groundId,
                allowPast: $isManual
            );

            if (! $availability['is_open']) {
                throw ValidationException::withMessages([
                    'booking_date' => 'This venue is unavailable on the selected date: ' . ($availability['closed_reason'] ?? 'Closed'),
                ]);
            }

            $slotMap = collect($availability['slots'])->keyBy('slot_key');
            $selectedSlots = [];

            foreach ($slotKeys as $key) {
                $slot = $slotMap->get($key);
                if (! $slot) {
                    throw ValidationException::withMessages(['slot_keys' => "Selected time slot ({$key}) is outside operating hours."]);
                }
                if (! $slot['is_selectable']) {
                    throw ValidationException::withMessages([
                        'slot_keys' => "Slot {$slot['label']} is no longer available ({$slot['reason']}). Please refresh your selection.",
                    ]);
                }
                $selectedSlots[] = $slot;
            }

            // Ensure strictly consecutive 30-min interval block (even across midnight!)
            $interval = max(30, (int) ($lockedTurf->slot_interval_minutes ?: 30));
            for ($i = 1; $i < count($selectedSlots); $i++) {
                $prevStart = Carbon::createFromFormat('Y-m-d H:i', $selectedSlots[$i - 1]['slot_key']);
                $currStart = Carbon::createFromFormat('Y-m-d H:i', $selectedSlots[$i]['slot_key']);
                if ((int) $prevStart->diffInMinutes($currStart) !== $interval) {
                    throw ValidationException::withMessages([
                        'slot_keys' => 'Please select consecutive time slots without gaps.',
                    ]);
                }
            }

            $durationMinutes = count($selectedSlots) * $interval;
            $minMinutes = max(30, (int) ($lockedTurf->min_booking_minutes ?: 30));
            if ($durationMinutes < $minMinutes) {
                throw ValidationException::withMessages([
                    'slot_keys' => "Minimum booking duration for {$lockedTurf->name} is {$minMinutes} minutes.",
                ]);
            }

            $category = ! empty($data['turf_category_id'])
                ? $lockedTurf->categories()->find((int) $data['turf_category_id'])
                : $lockedTurf->categories()->first();
            $sportName = $data['sport_name'] ?? $category?->name ?? ($lockedTurf->sports[0] ?? 'Multi-Sport');
            $maxPlayers = $lockedTurf->maxPlayersForSport($sportName, $category);
            $playerCount = max(1, (int) ($data['player_count'] ?? min(10, $maxPlayers)));

            if ($playerCount > $maxPlayers) {
                throw ValidationException::withMessages([
                    'player_count' => "Maximum allowed players for {$sportName} at this turf is {$maxPlayers}.",
                ]);
            }

            $firstSlotStart = Carbon::createFromFormat('Y-m-d H:i', $selectedSlots[0]['slot_key']);
            $lastSlotStart = Carbon::createFromFormat('Y-m-d H:i', $selectedSlots[count($selectedSlots) - 1]['slot_key']);
            $lastSlotEnd = $lastSlotStart->copy()->addMinutes($interval);

            // Prevent interval-overlapping reservations even if slot_interval_minutes changed between bookings
            $hasOverlap = BookingSlot::query()
                ->where('turf_id', $lockedTurf->id)
                ->whereIn('status', ['held', 'booked'])
                ->where('slot_start_at', '<', $lastSlotEnd)
                ->where('slot_end_at', '>', $firstSlotStart)
                ->when($groundId, function ($q) use ($groundId) {
                    $q->where(fn ($sub) => $sub->whereNull('ground_id')->orWhere('ground_id', $groundId));
                })
                ->lockForUpdate()
                ->exists();

            if ($hasOverlap) {
                throw ValidationException::withMessages([
                    'slot_keys' => 'Selected time range overlaps an existing reservation or hold. Please refresh slots.',
                ]);
            }

            $slotsSubtotal = round((float) collect($selectedSlots)->sum('rate'), 2);
            $holdMinutes = max(5, (int) ($lockedTurf->hold_minutes ?: 10));

            $booking = Booking::create([
                'booking_reference' => $this->nextBookingReference(),
                'owner_id' => $lockedTurf->owner_id,
                'turf_id' => $lockedTurf->id,
                'ground_id' => $groundId,
                'user_id' => $customer?->id,
                'turf_category_id' => $category?->id,
                'sport_name' => $sportName,
                'booking_date' => $bookingDate->toDateString(),
                'starts_at' => $firstSlotStart,
                'ends_at' => $lastSlotEnd,
                'slot_count' => count($selectedSlots),
                'duration_minutes' => $durationMinutes,
                'customer_name' => $data['customer_name'] ?? $customer?->name ?? 'Walk-in Guest',
                'customer_email' => $data['customer_email'] ?? $customer?->email,
                'customer_phone' => $data['customer_phone'] ?? $customer?->phone ?? '0000000000',
                'player_count' => $playerCount,
                'slots_subtotal' => $slotsSubtotal,
                'addons_total' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => $slotsSubtotal,
                'paid_amount' => 0,
                'balance_amount' => $slotsSubtotal,
                'booking_type' => $isManual ? 'manual' : 'online',
                'payment_option' => 'online_full',
                'payment_status' => 'pending',
                'status' => 'held',
                'hold_expires_at' => $isManual ? null : now()->addMinutes($holdMinutes),
            ]);

            try {
                foreach ($selectedSlots as $slot) {
                    $sStart = Carbon::createFromFormat('Y-m-d H:i', $slot['slot_key']);
                    $sEnd = $sStart->copy()->addMinutes($interval);

                    BookingSlot::create([
                        'booking_id' => $booking->id,
                        'turf_id' => $lockedTurf->id,
                        'ground_id' => $groundId,
                        'slot_date' => $sStart->toDateString(),
                        'start_time' => $slot['start_time'],
                        'end_time' => $slot['end_time'],
                        'slot_start_at' => $sStart,
                        'slot_end_at' => $sEnd,
                        'rate' => $slot['rate'],
                        'pricing_rule_label' => $slot['rate_tier'],
                        'status' => $isManual ? 'booked' : 'held',
                        'lock_key' => BookingSlot::makeLockKey($lockedTurf->id, $groundId, $sStart),
                    ]);
                }
            } catch (QueryException $e) {
                throw ValidationException::withMessages([
                    'slot_keys' => 'One or more slots were just reserved by another player. Please choose another time.',
                ]);
            }

            return $booking->fresh(['slots', 'turf', 'ground']);
        });
    }

    /**
     * Step 3: Save paid add-ons, coupon code, customer details, and validate sport max players.
     *
     * @throws ValidationException
     */
    public function updateAddonsAndDetails(Booking $booking, array $data, bool $enforceHoldWindow = true): Booking
    {
        return DB::transaction(function () use ($booking, $data, $enforceHoldWindow): Booking {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $turf = $booking->turf;

            if ($enforceHoldWindow && ($booking->status !== 'held' || $booking->isHoldExpired())) {
                $this->availability->releaseExpiredHolds($turf->id);
                throw ValidationException::withMessages([
                    'hold' => 'Your 10-minute slot hold has expired. Please re-select your slots.',
                ]);
            }

            $category = $booking->category;
            $sportName = $data['sport_name'] ?? $booking->sport_name;
            $maxPlayers = $turf->maxPlayersForSport($sportName, $category);
            $playerCount = max(1, (int) ($data['player_count'] ?? $booking->player_count));

            if ($playerCount > $maxPlayers) {
                throw ValidationException::withMessages([
                    'player_count' => "Maximum player capacity for {$sportName} is {$maxPlayers} players.",
                ]);
            }

            // Recompute Add-ons cleanly from owner's configured TurfAddon catalog
            $booking->addons()->delete();
            $addonsInput = (array) ($data['addons'] ?? []);
            $addonsTotal = 0.0;

            foreach ($addonsInput as $addonId => $qty) {
                $quantity = (int) $qty;
                if ($quantity <= 0) {
                    continue;
                }

                $addon = TurfAddon::query()
                    ->where('owner_id', $booking->owner_id)
                    ->where('is_available', true)
                    ->where(function ($q) use ($turf) {
                        $q->whereNull('turf_id')->orWhere('turf_id', $turf->id);
                    })
                    ->find((int) $addonId);

                if (! $addon) {
                    continue;
                }

                $clampedQty = min($quantity, max(1, (int) $addon->max_quantity));
                $lineTotal = $addon->calculatePrice($clampedQty, (int) $booking->slot_count, $playerCount);
                $addonsTotal += $lineTotal;

                BookingAddon::create([
                    'booking_id' => $booking->id,
                    'turf_addon_id' => $addon->id,
                    'addon_name' => $addon->name,
                    'pricing_type' => $addon->pricing_type,
                    'unit_price' => (float) $addon->price,
                    'quantity' => $clampedQty,
                    'total_price' => $lineTotal,
                ]);
            }

            $slotsSubtotal = (float) $booking->slots_subtotal;
            $grossSubtotal = round($slotsSubtotal + $addonsTotal, 2);

            // Apply optional owner promo coupon
            $coupon = null;
            $couponCode = null;
            $discountAmount = 0.0;

            if (! empty($data['coupon_code'])) {
                $code = strtoupper(trim((string) $data['coupon_code']));
                $candidate = Coupon::query()
                    ->where('owner_id', $booking->owner_id)
                    ->where('code', $code)
                    ->first();

                if (! $candidate || $candidate->computedStatus() !== 'active') {
                    throw ValidationException::withMessages(['coupon_code' => "Promo code {$code} is invalid or expired."]);
                }
                if ($grossSubtotal < (float) $candidate->min_order_amount) {
                    throw ValidationException::withMessages([
                        'coupon_code' => "Promo code {$code} requires a minimum booking of ₹" . number_format((float) $candidate->min_order_amount, 0) . '.',
                    ]);
                }

                $coupon = $candidate;
                $couponCode = $candidate->code;
                $discountAmount = $candidate->discount_type === 'percent'
                    ? round($grossSubtotal * ((float) $candidate->discount_value / 100), 2)
                    : min($grossSubtotal, (float) $candidate->discount_value);

                if ($candidate->max_discount_amount && $discountAmount > (float) $candidate->max_discount_amount) {
                    $discountAmount = (float) $candidate->max_discount_amount;
                }
            }

            $totalAmount = max(0, round($grossSubtotal - $discountAmount, 2));

            $booking->update([
                'sport_name' => $sportName,
                'customer_name' => $data['customer_name'] ?? $booking->customer_name,
                'customer_phone' => $data['customer_phone'] ?? $booking->customer_phone,
                'customer_email' => $data['customer_email'] ?? $booking->customer_email,
                'player_count' => $playerCount,
                'custom_form_answers' => $data['custom_form_answers'] ?? $booking->custom_form_answers,
                'notes' => $data['notes'] ?? $booking->notes,
                'addons_total' => round($addonsTotal, 2),
                'coupon_id' => $coupon?->id,
                'coupon_code' => $couponCode,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'balance_amount' => max(0, round($totalAmount - (float) $booking->paid_amount, 2)),
            ]);

            return $booking->fresh(['slots', 'addons', 'turf', 'ground']);
        });
    }

    /**
     * Step 4A: Create a pending Razorpay order for online booking checkout (Full or Advance).
     *
     * @return array{ok: bool, order_id: string, key_id: string, amount_paise: int, currency: string, charge_amount: float, name: string, description: string, prefill: array<string, string>}
     *
     * @throws ValidationException
     */
    public function prepareRazorpayBookingOrder(Booking $booking, string $paymentOption, string $method = 'razorpay_upi'): array
    {
        return DB::transaction(function () use ($booking, $paymentOption, $method): array {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $turf = Turf::where('id', $booking->turf_id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== 'held' || $booking->isHoldExpired()) {
                $this->availability->releaseExpiredHolds($turf->id);
                throw ValidationException::withMessages([
                    'payment' => 'Your temporary slot hold expired. Please select available slots again.',
                ]);
            }

            $onArrivalMinPct = $turf->onArrivalMinPercent();
            $isOnArrivalDeposit = $paymentOption === 'offline_turf' && $onArrivalMinPct > 0;

            if ($isOnArrivalDeposit) {
                if (! $turf->offline_payment_enabled) {
                    throw ValidationException::withMessages([
                        'payment' => 'Pay-on-arrival is disabled for this venue.',
                    ]);
                }
            } elseif ($paymentOption === 'offline_turf') {
                throw ValidationException::withMessages([
                    'payment' => 'Online payment is not required for 0% on-arrival bookings.',
                ]);
            } elseif (! $turf->online_payment_enabled) {
                throw ValidationException::withMessages([
                    'payment' => 'Online payment is disabled for this venue.',
                ]);
            }

            $conflictExists = BookingSlot::query()
                ->where('turf_id', $turf->id)
                ->where('booking_id', '!=', $booking->id)
                ->whereIn('status', ['held', 'booked'])
                ->where('slot_start_at', '<', $booking->ends_at)
                ->where('slot_end_at', '>', $booking->starts_at)
                ->when($booking->ground_id, function ($q) use ($booking) {
                    $q->where(function ($sub) use ($booking) {
                        $sub->whereNull('ground_id')->orWhere('ground_id', $booking->ground_id);
                    });
                })
                ->exists();

            if ($conflictExists) {
                throw ValidationException::withMessages([
                    'payment' => 'Slot availability changed while waiting. Please select fresh slots.',
                ]);
            }

            $total = (float) $booking->total_amount;
            $advancePct = max(0, min(100, (int) ($turf->advance_percent ?? 0)));
            if ($isOnArrivalDeposit) {
                $isAdvance = $onArrivalMinPct < 100;
                $chargeAmount = $isAdvance ? round($total * ($onArrivalMinPct / 100), 2) : $total;
                $orderNote = "Pending {$onArrivalMinPct}% on-arrival token deposit Razorpay order";
            } else {
                $isAdvance = $paymentOption === 'online_advance' && $advancePct > 0 && $advancePct < 100;
                $chargeAmount = $isAdvance ? round($total * ($advancePct / 100), 2) : $total;
                $orderNote = $isAdvance ? "Pending {$advancePct}% Razorpay advance order" : 'Pending full Razorpay order';
            }

            $order = $this->paymentService->createOrder($chargeAmount, $booking->booking_reference, [
                'booking_id' => $booking->id,
                'booking_reference' => $booking->booking_reference,
                'turf_id' => $turf->id,
                'owner_id' => $turf->owner_id,
                'payment_option' => $paymentOption,
            ]);

            // Mark previous abandoned pending online orders for this booking as failed before storing the new order
            BookingPayment::where('booking_id', $booking->id)
                ->where('status', 'pending')
                ->whereNotNull('gateway_order_id')
                ->update(['status' => 'failed', 'failure_reason' => 'Replaced by new checkout attempt']);

            BookingPayment::create([
                'booking_id' => $booking->id,
                'owner_id' => $booking->owner_id,
                'user_id' => $booking->user_id,
                'payment_reference' => $this->nextPaymentReference(),
                'gateway_order_id' => $order['order_id'],
                'amount' => $chargeAmount,
                'method' => in_array($method, ['razorpay_upi', 'razorpay_card', 'razorpay_netbanking'], true) ? $method : 'razorpay_upi',
                'payment_kind' => $isAdvance ? 'advance' : 'full',
                'status' => 'pending',
                'notes' => $orderNote,
            ]);

            return [
                'ok' => true,
                'order_id' => $order['order_id'],
                'key_id' => $order['key_id'],
                'amount_paise' => $order['amount_paise'],
                'currency' => $order['currency'],
                'charge_amount' => $chargeAmount,
                'name' => $turf->name,
                'description' => "Booking {$booking->booking_reference} ({$booking->durationLabel()})",
                'prefill' => [
                    'name' => $booking->customer_name,
                    'email' => $booking->customer_email ?: '',
                    'contact' => $booking->customer_phone ?: '',
                ],
            ];
        });
    }

    /**
     * Step 4 -> 5: Re-verify availability inside DB lock, verify Razorpay signature (or mark offline pending), and confirm.
     *
     * @throws ValidationException
     */
    public function finalizeBookingPayment(
        Booking $booking,
        string $paymentOption,
        string $method,
        ?string $razorpayOrderId = null,
        ?string $razorpayPaymentId = null,
        ?string $razorpaySignature = null
    ): Booking {
        $finalized = DB::transaction(function () use ($booking, $paymentOption, $method, $razorpayOrderId, $razorpayPaymentId, $razorpaySignature): Booking {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $turf = Turf::where('id', $booking->turf_id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== 'held' || $booking->isHoldExpired()) {
                $this->availability->releaseExpiredHolds($turf->id);
                throw ValidationException::withMessages([
                    'payment' => 'Your temporary slot hold expired before payment completion. Please pick slots again.',
                ]);
            }

            // Recheck conflict invariant inside locked transaction before committing
            $conflictExists = BookingSlot::query()
                ->where('turf_id', $turf->id)
                ->where('booking_id', '!=', $booking->id)
                ->whereIn('status', ['held', 'booked'])
                ->where('slot_start_at', '<', $booking->ends_at)
                ->where('slot_end_at', '>', $booking->starts_at)
                ->when($booking->ground_id, function ($q) use ($booking) {
                    $q->where(function ($sub) use ($booking) {
                        $sub->whereNull('ground_id')->orWhere('ground_id', $booking->ground_id);
                    });
                })
                ->exists();

            if ($conflictExists) {
                throw ValidationException::withMessages([
                    'payment' => 'Slot availability changed while waiting. Please select fresh slots.',
                ]);
            }

            $total = (float) $booking->total_amount;
            $onArrivalMinPct = $turf->onArrivalMinPercent();
            $isOfflineOption = $paymentOption === 'offline_turf';
            $isOfflineMethod = in_array($method, ['offline_cash', 'offline_upi', 'bank_transfer'], true);
            $requiresOnArrivalDeposit = $isOfflineOption && $onArrivalMinPct > 0;
            $isPureOffline = ($isOfflineOption || $isOfflineMethod) && ! $requiresOnArrivalDeposit;

            if ($isOfflineOption && ! $turf->offline_payment_enabled) {
                throw ValidationException::withMessages(['method' => 'Offline pay-at-turf is disabled for this venue.']);
            }
            if ($isPureOffline && ! $turf->offline_payment_enabled) {
                throw ValidationException::withMessages(['method' => 'Offline pay-at-turf is disabled for this venue.']);
            }
            if ($isPureOffline && $onArrivalMinPct > 0) {
                throw ValidationException::withMessages([
                    'payment' => "Pay-on-arrival requires paying {$onArrivalMinPct}% (₹" . number_format(round($total * ($onArrivalMinPct / 100), 2), 0) . ') online first before booking creation.',
                ]);
            }
            if ($requiresOnArrivalDeposit && $isOfflineMethod) {
                throw ValidationException::withMessages([
                    'payment' => "Please pay the mandatory {$onArrivalMinPct}% on-arrival token deposit online via UPI, Card, or NetBanking.",
                ]);
            }
            if (! $isOfflineOption && ! $isOfflineMethod && ! $turf->online_payment_enabled) {
                throw ValidationException::withMessages(['method' => 'Online payment is disabled for this venue.']);
            }

            if ($isPureOffline) {
                $booking->update([
                    'payment_option' => 'offline_turf',
                    'payment_status' => 'pending',
                    'paid_amount' => 0,
                    'balance_amount' => $total,
                    'status' => 'pending',
                    'hold_expires_at' => null,
                ]);

                BookingPayment::create([
                    'booking_id' => $booking->id,
                    'owner_id' => $booking->owner_id,
                    'user_id' => $booking->user_id,
                    'payment_reference' => $this->nextPaymentReference(),
                    'amount' => $total,
                    'method' => $isOfflineMethod ? $method : 'offline_cash',
                    'payment_kind' => 'full',
                    'status' => 'pending',
                    'notes' => 'Pay at turf reception selected by customer',
                ]);
            } else {
                $advancePct = max(0, min(100, (int) ($turf->advance_percent ?? 0)));
                if ($requiresOnArrivalDeposit) {
                    $isAdvance = $onArrivalMinPct < 100;
                    $chargeAmount = $isAdvance ? round($total * ($onArrivalMinPct / 100), 2) : $total;
                    $balance = max(0, round($total - $chargeAmount, 2));
                    $depositNote = "Online {$onArrivalMinPct}% on-arrival token deposit verified; ₹" . number_format($balance, 0) . ' payable at turf';
                    $storedOption = 'offline_turf';
                } else {
                    $isAdvance = $paymentOption === 'online_advance' && $advancePct > 0 && $advancePct < 100;
                    $chargeAmount = $isAdvance ? round($total * ($advancePct / 100), 2) : $total;
                    $balance = max(0, round($total - $chargeAmount, 2));
                    $depositNote = $isAdvance ? "Online {$advancePct}% advance verified via Razorpay" : 'Full online payment verified via Razorpay';
                    $storedOption = $isAdvance ? 'online_advance' : 'online_full';
                }

                if ($this->paymentService->isLiveCheckoutConfigured()) {
                    if (empty($razorpayOrderId) || empty($razorpayPaymentId) || empty($razorpaySignature)) {
                        throw ValidationException::withMessages([
                            'payment' => $requiresOnArrivalDeposit
                                ? "Complete the {$onArrivalMinPct}% Razorpay token deposit popup to create and lock your on-arrival booking."
                                : 'Please complete the Razorpay Checkout popup to confirm your online payment.',
                        ]);
                    }

                    $pendingPayment = BookingPayment::where('booking_id', $booking->id)
                        ->where('gateway_order_id', $razorpayOrderId)
                        ->lockForUpdate()
                        ->first();

                    if (! $pendingPayment || abs((float) $pendingPayment->amount - $chargeAmount) >= 0.01) {
                        throw ValidationException::withMessages([
                            'payment' => 'Payment order mismatch detected. Please initiate checkout again.',
                        ]);
                    }

                    if (! $this->paymentService->verifySignature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)) {
                        $pendingPayment->update([
                            'status' => 'failed',
                            'failure_reason' => 'Razorpay signature verification failed',
                        ]);

                        throw ValidationException::withMessages([
                            'payment' => 'Razorpay payment signature verification failed. Please retry.',
                        ]);
                    }

                    $rzpData = $this->paymentService->ensurePaymentCaptured(
                        $razorpayPaymentId,
                        (int) round($chargeAmount * 100)
                    );
                    $resolvedMethod = $this->paymentService->mapRazorpayMethod(
                        $rzpData['method'] ?? null,
                        in_array($method, ['razorpay_upi', 'razorpay_card', 'razorpay_netbanking'], true) ? $method : 'razorpay_upi'
                    );

                    $pendingPayment->update([
                        'gateway_payment_id' => $razorpayPaymentId,
                        'gateway_signature' => $razorpaySignature,
                        'method' => $resolvedMethod,
                        'gateway_method' => $rzpData['method'] ?? null,
                        'status' => 'paid',
                        'paid_at' => now(),
                        'failure_reason' => null,
                        'notes' => $depositNote,
                    ]);
                } else {
                    $order = $this->paymentService->createOrder($chargeAmount, $booking->booking_reference, [
                        'booking_id' => $booking->id,
                        'turf_id' => $turf->id,
                    ]);

                    BookingPayment::create([
                        'booking_id' => $booking->id,
                        'owner_id' => $booking->owner_id,
                        'user_id' => $booking->user_id,
                        'payment_reference' => $this->nextPaymentReference(),
                        'gateway_order_id' => $order['order_id'],
                        'gateway_payment_id' => $razorpayPaymentId ?: ('pay_' . Str::upper(Str::random(12))),
                        'gateway_signature' => $razorpaySignature,
                        'amount' => $chargeAmount,
                        'method' => $method,
                        'payment_kind' => $isAdvance ? 'advance' : 'full',
                        'status' => 'paid',
                        'paid_at' => now(),
                        'notes' => $requiresOnArrivalDeposit
                            ? "Online {$onArrivalMinPct}% on-arrival token deposit payment"
                            : ($isAdvance ? "Online {$advancePct}% advance payment" : 'Full online payment verified'),
                    ]);
                }

                $booking->update([
                    'payment_option' => $storedOption,
                    'payment_status' => $balance > 0 ? 'partially_paid' : 'paid',
                    'paid_amount' => $chargeAmount,
                    'balance_amount' => $balance,
                    'status' => $turf->auto_confirm ? 'confirmed' : 'pending',
                    'confirmed_at' => $turf->auto_confirm ? now() : null,
                    'hold_expires_at' => null,
                ]);
            }

            $booking->slots()->update(['status' => 'booked']);

            if ($booking->coupon) {
                $booking->coupon->increment('used_count');
            }

            CommunicationLog::create([
                'owner_id' => $booking->owner_id,
                'channel' => 'email',
                'recipient' => $booking->customer_email ?: $booking->customer_phone,
                'template_name' => 'Booking Confirmation',
                'subject' => "Booking {$booking->booking_reference} ({$turf->name})",
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            activity_log('booking.confirmed', "Finalized booking {$booking->booking_reference} ({$booking->status})", $booking, $booking->owner_id);

            return $booking->fresh(['slots', 'addons', 'payments', 'turf', 'ground']);
        });

        $this->mails->sendBookingLifecycle($finalized, $finalized->status === 'confirmed' ? 'confirmed' : 'pending');

        return $finalized;
    }

    /**
     * Idempotent webhook reconciliation when Razorpay captures payment asynchronously.
     */
    public function confirmPaidGatewayOrderFromWebhook(
        BookingPayment $bookingPayment,
        ?string $gatewayPaymentId = null,
        ?string $rzpMethod = null
    ): ?Booking {
        $webhookBooked = DB::transaction(function () use ($bookingPayment, $gatewayPaymentId, $rzpMethod): ?Booking {
            $lockedPay = BookingPayment::where('id', $bookingPayment->id)->lockForUpdate()->first();
            if (! $lockedPay || $lockedPay->status === 'paid') {
                return $lockedPay?->booking;
            }

            $booking = Booking::where('id', $lockedPay->booking_id)->lockForUpdate()->first();
            if (! $booking || in_array($booking->status, ['cancelled', 'expired'], true)) {
                return null;
            }

            $turf = $booking->turf;
            $chargeAmount = (float) $lockedPay->amount;
            $balance = max(0, round((float) $booking->total_amount - $chargeAmount, 2));
            $isAdvance = $lockedPay->payment_kind === 'advance' && $balance > 0;

            $lockedPay->update([
                'gateway_payment_id' => $gatewayPaymentId ?: $lockedPay->gateway_payment_id,
                'method' => $this->paymentService->mapRazorpayMethod($rzpMethod, $lockedPay->method),
                'gateway_method' => $rzpMethod,
                'status' => 'paid',
                'paid_at' => now(),
                'failure_reason' => null,
                'notes' => 'Verified via Razorpay Webhook',
            ]);

            $booking->update([
                'payment_option' => $isAdvance ? 'online_advance' : 'online_full',
                'payment_status' => $balance > 0 ? 'partially_paid' : 'paid',
                'paid_amount' => $chargeAmount,
                'balance_amount' => $balance,
                'status' => ($turf && $turf->auto_confirm) ? 'confirmed' : 'pending',
                'confirmed_at' => ($turf && $turf->auto_confirm) ? ($booking->confirmed_at ?: now()) : $booking->confirmed_at,
                'hold_expires_at' => null,
            ]);

            $booking->slots()->update(['status' => 'booked']);

            activity_log('booking.webhook_paid', "Razorpay webhook verified payment on {$booking->booking_reference}", $booking, $booking->owner_id);

            return $booking->fresh(['slots', 'payments', 'turf', 'ground']);
        });

        if ($webhookBooked) {
            $this->mails->sendBookingLifecycle($webhookBooked, $webhookBooked->status === 'confirmed' ? 'confirmed' : 'pending');
        }

        return $webhookBooked;
    }

    /**
     * Record an additional offline balance payment from Owner Booking Detail.
     */
    public function recordOfflineBalancePayment(Booking $booking, float $amount, string $method, ?string $notes = null): Booking
    {
        return DB::transaction(function () use ($booking, $amount, $method, $notes): Booking {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $total = (float) $booking->total_amount;
            $newPaid = min($total, round((float) $booking->paid_amount + $amount, 2));
            $balance = max(0, round($total - $newPaid, 2));

            BookingPayment::create([
                'booking_id' => $booking->id,
                'owner_id' => $booking->owner_id,
                'user_id' => $booking->user_id,
                'payment_reference' => $this->nextPaymentReference(),
                'amount' => $amount,
                'method' => $method,
                'payment_kind' => 'balance',
                'status' => 'paid',
                'paid_at' => now(),
                'notes' => $notes ?: 'Offline payment collected at turf',
            ]);

            $booking->update([
                'paid_amount' => $newPaid,
                'balance_amount' => $balance,
                'payment_status' => $balance <= 0 ? 'paid' : 'partially_paid',
                'status' => $booking->status === 'pending' ? 'confirmed' : $booking->status,
                'confirmed_at' => $booking->confirmed_at ?: now(),
            ]);

            activity_log('booking.payment_recorded', "Recorded ₹" . number_format($amount, 2) . " on {$booking->booking_reference}", $booking, $booking->owner_id);

            return $booking->fresh(['payments']);
        });
    }

    /**
     * Cancel a booking and immediately free all locked BookingSlots for other players.
     */
    public function cancelBooking(Booking $booking, ?string $reason = null): Booking
    {
        $cancelled = DB::transaction(function () use ($booking, $reason): Booking {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $reason ?: 'Cancelled',
                'payment_status' => (float) $booking->paid_amount > 0 ? 'refunded' : $booking->payment_status,
                'hold_expires_at' => null,
            ]);

            $booking->slots()->update([
                'status' => 'released',
                'lock_key' => null,
            ]);

            activity_log('booking.cancelled', "Cancelled booking {$booking->booking_reference}", $booking, $booking->owner_id);

            return $booking->fresh(['slots', 'turf', 'ground']);
        });

        $this->mails->sendBookingLifecycle($cancelled, 'cancelled');

        return $cancelled;
    }

    protected function nextBookingReference(): string
    {
        $seq = ((int) Booking::withTrashed()->max('id')) + 1001;
        do {
            $ref = 'YT-' . now()->format('Y') . '-' . str_pad((string) $seq++, 4, '0', STR_PAD_LEFT);
        } while (Booking::withTrashed()->where('booking_reference', $ref)->exists());

        return $ref;
    }

    protected function nextPaymentReference(): string
    {
        $seq = ((int) BookingPayment::max('id')) + 5001;
        do {
            $ref = 'PAY-' . now()->format('Y') . '-' . str_pad((string) $seq++, 4, '0', STR_PAD_LEFT);
        } while (BookingPayment::where('payment_reference', $ref)->exists());

        return $ref;
    }
}
