<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreReviewRequest;
use App\Models\Booking;
use App\Models\Turf;
use App\Models\TurfReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $reviews = $user->reviews()
            ->with('turf')
            ->latest('id')
            ->paginate(10);

        $approvedTurfs = Turf::where('status', 'approved')
            ->orderBy('name')
            ->get();

        $reviewedTurfIds = $user->reviews()->pluck('turf_id')->all();
        $unreviewedTurfs = $approvedTurfs->whereNotIn('id', $reviewedTurfIds)->values();

        return view('customer.reviews.index', compact('user', 'reviews', 'approvedTurfs', 'unreviewedTurfs'));
    }

    public function store(StoreReviewRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();
        $turf = Turf::where('status', 'approved')->findOrFail($validated['turf_id']);

        $verifiedBooking = Booking::query()
            ->where('user_id', $user->id)
            ->where('turf_id', $turf->id)
            ->whereIn('status', ['confirmed', 'completed'])
            ->latest('id')
            ->first();

        if (! $verifiedBooking) {
            return back()
                ->withErrors(['turf_id' => 'Only customers with a confirmed or completed booking at this venue can submit a verified review.'])
                ->withInput();
        }

        $review = TurfReview::create([
            'user_id' => $user->id,
            'turf_id' => $turf->id,
            'owner_id' => $turf->owner_id,
            'booking_id' => $verifiedBooking->id,
            'is_verified_booking' => true,
            'rating' => $validated['rating'],
            'title' => $validated['title'] ?? null,
            'comment' => $validated['comment'],
            'match_date' => $validated['match_date'] ?? $verifiedBooking->booking_date,
            'status' => 'published',
        ]);

        activity_log('review.created', "Submitted {$review->rating}★ review for {$turf->name}", $review, $turf->owner_id);

        return redirect()->route('customer.reviews.index')
            ->with('success', "Thank you! Your {$review->rating}-star review for {$turf->name} is published.");
    }

    public function update(StoreReviewRequest $request, TurfReview $review): RedirectResponse
    {
        abort_unless((int) $review->user_id === Auth::id(), 403);
        $validated = $request->validated();

        $review->update([
            'rating' => $validated['rating'],
            'title' => $validated['title'] ?? null,
            'comment' => $validated['comment'],
            'match_date' => $validated['match_date'] ?? null,
        ]);

        activity_log('review.updated', "Updated review #{$review->id}", $review, $review->owner_id);

        return redirect()->route('customer.reviews.index')->with('success', 'Your review has been updated.');
    }

    public function destroy(TurfReview $review): RedirectResponse
    {
        abort_unless((int) $review->user_id === Auth::id(), 403);
        $review->delete();

        activity_log('review.deleted', "Deleted review #{$review->id}", $review, $review->owner_id);

        return redirect()->route('customer.reviews.index')->with('success', 'Review deleted.');
    }
}
