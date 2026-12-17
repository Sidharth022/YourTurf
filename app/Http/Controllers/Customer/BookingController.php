<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Booking\BookingService;
use App\Services\Booking\SlotAvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookingService,
        protected SlotAvailabilityService $availability
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $this->availability->releaseExpiredHolds();

        $tab = $request->get('tab', 'all');

        $query = $user->bookings()
            ->with(['turf:id,name,slug,city', 'ground:id,name', 'addons'])
            ->latest('starts_at');

        match ($tab) {
            'upcoming' => $query->where('starts_at', '>=', now())->whereIn('status', ['pending', 'confirmed', 'held']),
            'completed' => $query->where(function ($q) {
                $q->where('status', 'completed')
                    ->orWhere(fn ($sub) => $sub->where('status', 'confirmed')->where('ends_at', '<', now()));
            }),
            'cancelled' => $query->where('status', 'cancelled'),
            'held' => $query->where('status', 'held'),
            default => $query->where('status', '!=', 'expired'),
        };

        $bookings = $query->paginate(12)->withQueryString();

        return view('customer.bookings.index', compact('user', 'bookings', 'tab'));
    }

    public function show(Booking $booking): View
    {
        abort_unless((int) $booking->user_id === (int) Auth::id(), 403, 'Unauthorized booking access.');
        $booking->load(['turf', 'ground', 'category', 'slots', 'addons', 'payments']);

        return view('customer.bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless((int) $booking->user_id === (int) Auth::id(), 403, 'Unauthorized booking access.');

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if (in_array($booking->status, ['cancelled', 'completed', 'expired'], true)) {
            return back()->with('warning', 'This booking cannot be cancelled.');
        }

        if (in_array($booking->status, ['confirmed', 'pending'], true) && $booking->starts_at) {
            $cutoffHours = (int) ($booking->turf?->cancellation_hours ?? 4);
            $hoursRemaining = now()->diffInHours($booking->starts_at, false);
            if ($hoursRemaining < $cutoffHours && $booking->booking_type !== 'manual') {
                return back()->with('error', "Online cancellations close {$cutoffHours} hours prior to slot start. Contact the venue directly for urgent requests.");
            }
        }

        $this->bookingService->cancelBooking(
            $booking,
            $validated['reason'] ?? 'Cancelled by customer'
        );

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('success', "Booking {$booking->booking_reference} cancelled and reserved slots released.");
    }

    public function repeat(Booking $booking): RedirectResponse
    {
        abort_unless((int) $booking->user_id === (int) Auth::id(), 403, 'Unauthorized booking access.');
        $turf = $booking->turf;
        abort_unless($turf && $turf->status === 'approved', 404);

        return redirect()->route('turfs.book', [
            'turf' => $turf->slug,
            'ground_id' => $booking->ground_id,
            'sport' => $booking->sport_name,
            'players' => $booking->player_count,
        ]);
    }
}
