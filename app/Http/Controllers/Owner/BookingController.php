<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreManualBookingRequest;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\CommunicationLog;
use App\Models\TurfSlotBlock;
use App\Services\Booking\BookingService;
use App\Services\Booking\SlotAvailabilityService;
use App\Traits\HandlesOwnerContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    use HandlesOwnerContext;

    public function __construct(
        protected BookingService $bookingService,
        protected SlotAvailabilityService $availability
    ) {}

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $this->availability->releaseExpiredHolds();

        $turfs = $owner->turfs()->orderBy('name')->get(['id', 'name']);

        $query = $owner->bookings()
            ->with(['turf:id,name', 'ground:id,name', 'category:id,name', 'addons'])
            ->when($request->filled('turf_id'), fn ($q) => $q->where('turf_id', $request->integer('turf_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->value()))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')->value()))
            ->when($request->filled('booking_type'), fn ($q) => $q->where('booking_type', $request->string('booking_type')->value()))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('booking_date', '>=', $request->string('date_from')->value()))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('booking_date', '<=', $request->string('date_to')->value()))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->string('search')->value()) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('booking_reference', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhere('customer_phone', 'like', $term)
                        ->orWhere('customer_email', 'like', $term);
                });
            });

        $bookings = $query->latest('starts_at')->paginate(15)->withQueryString();

        $baseQuery = $owner->bookings();
        $kpis = [
            'total' => (clone $baseQuery)->whereNotIn('status', ['expired'])->count(),
            'confirmed' => (clone $baseQuery)->whereIn('status', ['confirmed', 'completed'])->count(),
            'pending' => (clone $baseQuery)->whereIn('status', ['pending', 'held'])->count(),
            'today' => (clone $baseQuery)->whereDate('booking_date', today())->whereIn('status', ['pending', 'confirmed', 'completed'])->count(),
            'collected' => (float) (clone $baseQuery)->whereNotIn('status', ['cancelled', 'expired'])->sum('paid_amount'),
            'balance_due' => (float) (clone $baseQuery)->whereIn('status', ['pending', 'confirmed'])->sum('balance_amount'),
        ];

        return view('owner.bookings.index', compact('owner', 'turfs', 'bookings', 'kpis'));
    }

    public function calendar(Request $request): View
    {
        $owner = $this->owner();
        $this->availability->releaseExpiredHolds();

        $viewMode = in_array($request->get('view'), ['day', 'week', 'month'], true)
            ? $request->get('view')
            : 'day';

        $date = $request->filled('date')
            ? Carbon::parse($request->get('date'))->startOfDay()
            : today();

        $turfs = $owner->turfs()->orderBy('name')->get(['id', 'name']);
        $turfId = $request->filled('turf_id') ? $request->integer('turf_id') : null;

        [$rangeStart, $rangeEnd] = match ($viewMode) {
            'week' => [$date->copy()->startOfWeek(), $date->copy()->startOfWeek()->addDays(7)],
            'month' => [$date->copy()->startOfMonth()->startOfWeek(), $date->copy()->endOfMonth()->endOfWeek()->addSecond()],
            default => [$date->copy()->startOfDay(), $date->copy()->addDay()],
        };

        $bookings = $owner->bookings()
            ->with(['turf:id,name', 'ground:id,name'])
            ->whereIn('status', ['held', 'pending', 'confirmed', 'completed'])
            ->where('starts_at', '<', $rangeEnd)
            ->where('ends_at', '>', $rangeStart)
            ->when($turfId, fn ($q) => $q->where('turf_id', $turfId))
            ->orderBy('starts_at')
            ->get();

        $blocks = $owner->slotBlocks()
            ->with(['turf:id,name', 'ground:id,name'])
            ->where('starts_at', '<', $rangeEnd)
            ->where('ends_at', '>', $rangeStart)
            ->when($turfId, fn ($q) => $q->where('turf_id', $turfId))
            ->orderBy('starts_at')
            ->get();

        $calendarDays = [];
        if ($viewMode === 'week') {
            for ($i = 0; $i < 7; $i++) {
                $calendarDays[] = $date->copy()->startOfWeek()->addDays($i);
            }
        } elseif ($viewMode === 'month') {
            $cursor = $rangeStart->copy()->startOfDay();
            $endDay = $date->copy()->endOfMonth()->endOfWeek()->startOfDay();
            while ($cursor->lte($endDay)) {
                $calendarDays[] = $cursor->copy();
                $cursor->addDay();
            }
        }

        return view('owner.bookings.calendar', compact(
            'owner',
            'viewMode',
            'date',
            'turfs',
            'turfId',
            'bookings',
            'blocks',
            'calendarDays'
        ));
    }

    public function create(Request $request): View
    {
        $owner = $this->owner();
        $turfs = $owner->turfs()
            ->with(['grounds' => fn ($q) => $q->where('is_active', true), 'categories'])
            ->orderBy('name')
            ->get();

        $addons = $owner->addons()
            ->where('is_available', true)
            ->orderBy('sort_order')
            ->get();

        $selectedTurf = $request->filled('turf_id')
            ? $turfs->firstWhere('id', $request->integer('turf_id'))
            : $turfs->first();

        $selectedDate = $request->filled('date')
            ? Carbon::parse($request->get('date'))->toDateString()
            : today()->toDateString();

        return view('owner.bookings.create', compact('owner', 'turfs', 'addons', 'selectedTurf', 'selectedDate'));
    }

    public function slots(Request $request): JsonResponse
    {
        $owner = $this->owner();
        $turf = $owner->turfs()->findOrFail($request->integer('turf_id'));
        $date = Carbon::parse($request->get('date', today()->toDateString()))->startOfDay();
        $groundId = $request->filled('ground_id') ? $request->integer('ground_id') : null;

        $payload = $this->availability->getSlotsForDate($turf, $date, $groundId, null, true);

        return response()->json($payload);
    }

    public function store(StoreManualBookingRequest $request): RedirectResponse
    {
        $owner = $this->owner();
        $booking = $this->bookingService->createManualBooking($owner, $request->validated());

        return redirect()
            ->route('owner.bookings.show', $booking)
            ->with('success', "Walk-in / manual booking {$booking->booking_reference} created cleanly.");
    }

    public function show(Booking $booking): View
    {
        $this->authorizeOwnerRecord($booking);
        $owner = $this->owner();
        $booking->load(['turf', 'ground', 'category', 'user', 'slots', 'addons', 'payments']);

        return view('owner.bookings.show', compact('owner', 'booking'));
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeOwnerRecord($booking);
        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,completed'],
        ]);

        if (in_array($booking->status, ['cancelled', 'expired'], true)) {
            return back()->with('warning', 'Cancelled or expired bookings cannot change status.');
        }

        DB::transaction(function () use ($booking, $validated): void {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            $updates = [
                'status' => $validated['status'],
                'hold_expires_at' => null,
            ];

            if ($validated['status'] === 'confirmed' && ! $locked->confirmed_at) {
                $updates['confirmed_at'] = now();
            }

            $locked->update($updates);
            $locked->slots()->update(['status' => 'booked']);

            CommunicationLog::create([
                'owner_id' => $locked->owner_id,
<<<<<<< HEAD
                'channel' => 'in_app',
                'recipient' => $locked->customer_email ?: $locked->customer_phone,
                'subject' => "Booking {$locked->booking_reference} marked " . ucfirst($validated['status']),
                'body' => "Owner updated booking {$locked->booking_reference} for {$locked->turf->name} to {$validated['status']}.",
                'status' => 'logged',
=======
                'channel' => 'email',
                'recipient' => $locked->customer_email ?: $locked->customer_phone,
                'template_name' => 'Booking Status Update',
                'subject' => "Booking {$locked->booking_reference} marked " . ucfirst($validated['status']),
                'status' => 'sent',
>>>>>>> b3fb39d (Changes)
                'sent_at' => now(),
            ]);

            activity_log('booking.status_updated', "Updated booking {$locked->booking_reference} to {$validated['status']}", $locked, $locked->owner_id);
        });

        return back()->with('success', 'Booking status updated to ' . ucfirst($validated['status']) . '.');
    }

    public function recordPayment(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeOwnerRecord($booking);
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:500000'],
            'method' => ['required', 'in:offline_cash,offline_upi,bank_transfer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->bookingService->recordOfflineBalancePayment(
            $booking,
            (float) $validated['amount'],
            $validated['method'],
            $validated['notes'] ?? null
        );

        return back()->with('success', 'Offline payment of ₹' . number_format((float) $validated['amount'], 0) . ' recorded.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeOwnerRecord($booking);
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->bookingService->cancelBooking($booking, $validated['reason'] ?? 'Cancelled by Turf Owner');

        return back()->with('success', "Booking {$booking->booking_reference} cancelled and slots released.");
    }

    public function reports(Request $request): View|StreamedResponse
    {
        $owner = $this->owner();
        $from = $request->filled('date_from')
            ? Carbon::parse($request->get('date_from'))->startOfDay()
            : now()->startOfMonth();
        $to = $request->filled('date_to')
            ? Carbon::parse($request->get('date_to'))->endOfDay()
            : now()->endOfDay();

        $bookings = $owner->bookings()
            ->with(['turf:id,name', 'addons'])
            ->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])
            ->whereNotIn('status', ['expired'])
            ->latest('booking_date')
            ->get();

        if ($request->get('export') === 'csv') {
            $filename = 'bookings-report-' . now()->format('Ymd') . '.csv';

            return response()->streamDownload(function () use ($bookings): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Reference', 'Turf', 'Date', 'Window', 'Duration', 'Customer', 'Phone', 'Players', 'Slots Total', 'Add-ons Total', 'Discount', 'Grand Total', 'Paid', 'Balance', 'Booking Status', 'Payment Status', 'Source']);
                foreach ($bookings as $b) {
                    fputcsv($handle, [
                        $b->booking_reference,
                        $b->turf?->name,
                        $b->booking_date?->toDateString(),
                        $b->timeWindowLabel(),
                        $b->durationLabel(),
                        $b->customer_name,
                        $b->customer_phone,
                        $b->player_count,
                        $b->slots_subtotal,
                        $b->addons_total,
                        $b->discount_amount,
                        $b->total_amount,
                        $b->paid_amount,
                        $b->balance_amount,
                        ucfirst($b->status),
                        ucfirst($b->payment_status),
                        ucfirst($b->booking_type),
                    ]);
                }
                fclose($handle);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        $activeBookings = $bookings->whereNotIn('status', ['cancelled']);
        $summary = [
            'total_bookings' => $activeBookings->count(),
            'online_bookings' => $activeBookings->where('booking_type', 'online')->count(),
            'manual_bookings' => $activeBookings->where('booking_type', 'manual')->count(),
            'cancelled_bookings' => $bookings->where('status', 'cancelled')->count(),
            'gross_revenue' => (float) $activeBookings->sum('total_amount'),
            'collected_revenue' => (float) $activeBookings->sum('paid_amount'),
            'addons_revenue' => (float) $activeBookings->sum('addons_total'),
            'pending_balance' => (float) $activeBookings->sum('balance_amount'),
            'total_hours' => round(((int) $activeBookings->sum('duration_minutes')) / 60, 1),
        ];

        $byTurf = $activeBookings->groupBy('turf_id')->map(function ($group) {
            return [
                'turf' => $group->first()?->turf?->name ?? 'Turf',
                'count' => $group->count(),
                'hours' => round(((int) $group->sum('duration_minutes')) / 60, 1),
                'revenue' => (float) $group->sum('total_amount'),
                'collected' => (float) $group->sum('paid_amount'),
            ];
        })->values();

        return view('owner.bookings.reports', compact('owner', 'from', 'to', 'bookings', 'summary', 'byTurf'));
    }
}
