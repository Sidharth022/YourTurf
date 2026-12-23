<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Turf;
use App\Models\TurfAddon;
use App\Services\Booking\BookingService;
use App\Services\Booking\SlotAvailabilityService;
use App\Services\PaymentService;
use App\Services\WalletService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class BookingFlowController extends Controller
{
    public function __construct(
        protected SlotAvailabilityService $availability,
        protected BookingService $bookingService
    ) {}

    /**
     * Step 1 & Step 2: Select Venue Date, Category/Ground & Consecutive Movie-Seat Time Slots.
     */
    public function start(Request $request, Turf $turf): View
    {
        $turf->loadMissing('owner');
        abort_unless($turf->status === 'approved' && $turf->hasActiveOwnerPlan(), 404);

        $turf->load([
            'owner',
            'categories' => fn ($q) => $q->where('is_active', true),
            'grounds' => fn ($q) => $q->where('is_active', true),
            'pricingRules' => fn ($q) => $q->where('is_active', true),
        ]);

        $addons = TurfAddon::query()
            ->where('owner_id', $turf->owner_id)
            ->where('is_available', true)
            ->where(function ($q) use ($turf) {
                $q->whereNull('turf_id')->orWhere('turf_id', $turf->id);
            })
            ->orderBy('sort_order')
            ->get();

        $calendar = $this->availability->getCalendarAvailability($turf, max(1, (int) ($turf->max_advance_days ?: 30)));

        $requestedDate = $request->filled('date') ? $request->string('date')->value() : null;
        $firstOpen = collect($calendar)->firstWhere('status', 'open');
        $defaultDateStr = $requestedDate ?: ($firstOpen['date'] ?? now()->toDateString());
        try {
            $selectedDate = Carbon::parse($defaultDateStr)->startOfDay();
        } catch (\Throwable $e) {
            $selectedDate = now()->startOfDay();
        }

        $groundId = $request->filled('ground_id') ? $request->integer('ground_id') : null;
        $slotPayload = $this->availability->getSlotsForDate($turf, $selectedDate, $groundId, null, false);

        return view('booking.step1-slots', compact(
            'turf',
            'calendar',
            'selectedDate',
            'groundId',
            'slotPayload',
            'addons'
        ));
    }

    /**
     * Live AJAX endpoint returning real-time slots & pricing when date/ground changes.
     */
    public function availability(Request $request, Turf $turf): JsonResponse
    {
        $turf->loadMissing('owner');
        abort_unless($turf->status === 'approved' && $turf->hasActiveOwnerPlan(), 404);

        $rawDate = $request->get('date', now()->toDateString());
        $validator = Validator::make(['date' => $rawDate], ['date' => ['required', 'date']]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid date format provided.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $date = Carbon::parse((string) $rawDate)->startOfDay();
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Invalid date parameter.'], 422);
        }

        $groundId = $request->filled('ground_id') ? $request->integer('ground_id') : null;

        return response()->json(
            $this->availability->getSlotsForDate($turf, $date, $groundId, null, false)
        );
    }

    /**
     * Post-login GET fallback if a guest was redirected to login while submitting hold.
     */
    public function holdRedirect(Turf $turf): RedirectResponse
    {
        return redirect()->route('turfs.book', $turf)
            ->with('info', 'Signed in! Please confirm your time slots below to hold them.');
    }

    /**
     * Acquire temporary atomic DB hold across selected contiguous slots -> Step 3.
     */
    public function hold(Request $request, Turf $turf): RedirectResponse
    {
        $turf->loadMissing('owner');
        abort_unless($turf->status === 'approved' && $turf->hasActiveOwnerPlan(), 404);

        $validated = $request->validate([
            'booking_date' => ['required', 'date'],
            'ground_id' => ['nullable', 'integer'],
            'turf_category_id' => ['nullable', 'integer'],
            'sport_name' => ['nullable', 'string', 'max:100'],
            'slot_keys' => ['required', 'array', 'min:1'],
            'slot_keys.*' => ['string', 'max:25'],
            'player_count' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $booking = $this->bookingService->createHoldBooking($turf, Auth::user(), $validated);

        return redirect()
            ->route('customer.bookings.checkout.details', $booking)
            ->with('success', 'Slots held for ' . ($turf->hold_minutes ?: 10) . ' minutes! Complete add-ons and player details.');
    }

    /**
     * Step 3: Select Add-ons, Promo Code & Customer / Player Details.
     */
    public function details(Booking $booking): View|RedirectResponse
    {
        $this->authorizeCustomerBooking($booking);
        $this->availability->releaseExpiredHolds($booking->turf_id);
        $booking->refresh();

        if (in_array($booking->status, ['confirmed', 'pending', 'completed'], true)) {
            return redirect()->route('customer.bookings.confirmation', $booking);
        }

        if ($booking->status !== 'held' || $booking->isHoldExpired()) {
            return redirect()->route('turfs.book', $booking->turf)
                ->with('warning', 'Your temporary slot hold expired. Please select available slots again.');
        }

        $booking->load(['turf.categories', 'ground', 'category', 'slots', 'addons']);
        $turf = $booking->turf;

        $addons = TurfAddon::query()
            ->where('owner_id', $booking->owner_id)
            ->where('is_available', true)
            ->where(function ($q) use ($turf) {
                $q->whereNull('turf_id')->orWhere('turf_id', $turf->id);
            })
            ->orderBy('sort_order')
            ->get();

        $selectedAddons = $booking->addons->pluck('quantity', 'turf_addon_id')->all();
        $maxPlayers = $turf->maxPlayersForSport($booking->sport_name, $booking->category);

        return view('booking.step3-details', compact(
            'booking',
            'turf',
            'addons',
            'selectedAddons',
            'maxPlayers'
        ));
    }

    public function saveDetails(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeCustomerBooking($booking);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'sport_name' => ['nullable', 'string', 'max:100'],
            'player_count' => ['required', 'integer', 'min:1', 'max:200'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->bookingService->updateAddonsAndDetails($booking, $validated, true);

        return redirect()
            ->route('customer.bookings.checkout.payment', $booking)
            ->with('success', 'Details & add-ons updated! Complete payment to confirm.');
    }

    /**
     * Step 4: Payment Breakdown & Method Selection.
     */
    public function payment(Booking $booking, PaymentService $paymentService, WalletService $walletService): View|RedirectResponse
    {
        $this->authorizeCustomerBooking($booking);
        $this->availability->releaseExpiredHolds($booking->turf_id);
        $booking->refresh();

        if (in_array($booking->status, ['confirmed', 'pending', 'completed'], true)) {
            return redirect()->route('customer.bookings.confirmation', $booking);
        }

        if ($booking->status !== 'held' || $booking->isHoldExpired()) {
            return redirect()->route('turfs.book', $booking->turf)
                ->with('warning', 'Your slot hold expired before payment. Please pick slots again.');
        }

        $booking->load(['turf', 'ground', 'category', 'slots', 'addons']);
        $turf = $booking->turf;

        $advancePct = max(0, min(100, (int) ($turf->advance_percent ?? 0)));
        $hasAdvanceOption = $advancePct > 0 && $advancePct < 100;
        $advanceAmount = $hasAdvanceOption
            ? round((float) $booking->total_amount * ($advancePct / 100), 2)
            : (float) $booking->total_amount;

        $onArrivalMinPct = $turf->onArrivalMinPercent();
        $onArrivalDepositAmount = $onArrivalMinPct > 0
            ? round((float) $booking->total_amount * ($onArrivalMinPct / 100), 2)
            : 0.0;
        $onArrivalBalanceAmount = max(0, round((float) $booking->total_amount - $onArrivalDepositAmount, 2));

        $gateway = $paymentService->getGateway();
        $hasRazorpayCheckout = $paymentService->isLiveCheckoutConfigured($gateway)
            && ($turf->online_payment_enabled || ($turf->offline_payment_enabled && $onArrivalMinPct > 0));

        $fullSplit = $walletService->calculateOnlineSplit($turf, (float) $booking->total_amount, (float) $booking->total_amount);
        $advanceSplit = $walletService->calculateOnlineSplit($turf, (float) $booking->total_amount, $advanceAmount);
        $arrivalSplit = $onArrivalMinPct > 0
            ? $walletService->calculateOnlineSplit($turf, (float) $booking->total_amount, $onArrivalDepositAmount)
            : ['convenience_fee' => 0.0, 'total_gateway_charge' => 0.0];

        return view('booking.step4-payment', compact(
            'booking',
            'turf',
            'advancePct',
            'hasAdvanceOption',
            'advanceAmount',
            'onArrivalMinPct',
            'onArrivalDepositAmount',
            'onArrivalBalanceAmount',
            'fullSplit',
            'advanceSplit',
            'arrivalSplit',
            'gateway',
            'hasRazorpayCheckout'
        ));
    }

    /**
     * AJAX endpoint creating a Razorpay order for the held booking right before Checkout JS opens.
     */
    public function createRazorpayOrder(Request $request, Booking $booking): JsonResponse
    {
        $this->authorizeCustomerBooking($booking);

        $validated = $request->validate([
            'payment_option' => ['required', 'in:online_full,online_advance,offline_turf'],
            'payment_method' => ['nullable', 'in:razorpay_upi,razorpay_card,razorpay_netbanking'],
        ]);

        $payload = $this->bookingService->prepareRazorpayBookingOrder(
            $booking,
            $validated['payment_option'],
            $validated['payment_method'] ?? 'razorpay_upi'
        );

        return response()->json($payload);
    }

    public function completePayment(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeCustomerBooking($booking);

        $validated = $request->validate([
            'payment_option' => ['required', 'in:online_full,online_advance,offline_turf'],
            'payment_method' => ['required', 'in:razorpay_upi,razorpay_card,razorpay_netbanking,offline_cash,offline_upi'],
            'razorpay_order_id' => ['nullable', 'string', 'max:120'],
            'razorpay_payment_id' => ['nullable', 'string', 'max:120'],
            'razorpay_signature' => ['nullable', 'string', 'max:255'],
        ]);

        $confirmed = $this->bookingService->finalizeBookingPayment(
            $booking,
            $validated['payment_option'],
            $validated['payment_method'],
            $validated['razorpay_order_id'] ?? null,
            $validated['razorpay_payment_id'] ?? null,
            $validated['razorpay_signature'] ?? null
        );

        $msg = $confirmed->status === 'confirmed'
            ? "Booking {$confirmed->booking_reference} confirmed! Have a great match."
            : "Booking {$confirmed->booking_reference} submitted! Pay at turf reception to confirm.";

        return redirect()
            ->route('customer.bookings.confirmation', $confirmed)
            ->with('success', $msg);
    }

    /**
     * Step 5: Professional Confirmation & Thank You Screen.
     */
    public function confirmation(Booking $booking): View
    {
        $this->authorizeCustomerBooking($booking);
        $booking->load(['turf', 'ground', 'category', 'slots', 'addons', 'payments']);

        return view('booking.step5-confirmation', compact('booking'));
    }

    protected function authorizeCustomerBooking(Booking $booking): void
    {
        abort_unless((int) $booking->user_id === (int) Auth::id(), 403, 'Unauthorized booking access.');
    }
}
