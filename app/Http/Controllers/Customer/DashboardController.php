<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Turf;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $favouriteTurfs = $user->favouriteTurfs()
            ->where('turfs.status', 'approved')
            ->withCount('publishedReviews')
            ->withAvg('publishedReviews', 'rating')
            ->latest('turf_favourites.id')
            ->take(4)
            ->get();

        $recommendedQuery = Turf::query()
            ->where('status', 'approved')
            ->withCount('publishedReviews')
            ->withAvg('publishedReviews', 'rating');

        if ($user->preferred_city) {
            $recommendedQuery->orderByRaw('CASE WHEN city = ? THEN 0 ELSE 1 END', [$user->preferred_city]);
        }

        $recommendedTurfs = $recommendedQuery->latest('id')->take(3)->get();
        $upcomingBookings = $user->bookings()
            ->with(['turf:id,name,slug,city', 'ground:id,name'])
            ->whereIn('status', ['held', 'pending', 'confirmed'])
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->take(4)
            ->get();
        $recentReviews = $user->reviews()->with('turf')->latest('id')->take(4)->get();
        $recentTickets = $user->supportTickets()->with('turf')->latest('id')->take(4)->get();

        $stats = [
            'upcoming_bookings' => $user->bookings()->whereIn('status', ['held', 'pending', 'confirmed'])->where('ends_at', '>=', now())->count(),
            'total_bookings' => $user->bookings()->whereNotIn('status', ['expired', 'held'])->count(),
            'favourites_count' => $user->favouriteTurfs()->count(),
            'reviews_count' => $user->reviews()->count(),
            'open_tickets' => $user->supportTickets()->whereIn('status', ['open', 'in_progress'])->count(),
            'approved_turfs' => Turf::where('status', 'approved')->count(),
        ];

        $favouriteIds = $user->favouriteTurfs()->pluck('turfs.id')->all();

        return view('customer.dashboard', compact(
            'user',
            'stats',
            'upcomingBookings',
            'favouriteTurfs',
            'recommendedTurfs',
            'recentReviews',
            'recentTickets',
            'favouriteIds'
        ));
    }
}
