<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Turf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featuredTurfs = Turf::query()
            ->where('status', 'approved')
            ->withCount(['grounds', 'publishedReviews'])
            ->withAvg('publishedReviews', 'rating')
            ->latest('id')
            ->take(6)
            ->get();

        $cities = Turf::where('status', 'approved')
            ->whereNotNull('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        $favouriteIds = Auth::check() && Auth::user()->isCustomer()
            ? Auth::user()->favouriteTurfs()->pluck('turfs.id')->all()
            : [];

        return view('frontend.home', compact('featuredTurfs', 'cities', 'favouriteIds'));
    }

    public function turfs(Request $request): View
    {
        $query = Turf::query()
            ->where('status', 'approved')
            ->withCount(['grounds', 'services', 'publishedReviews'])
            ->withAvg('publishedReviews', 'rating');

        if ($request->filled('q')) {
            $qText = trim($request->string('q')->toString());
            $query->where(function ($sub) use ($qText) {
                $sub->where('name', 'like', "%{$qText}%")
                    ->orWhere('city', 'like', "%{$qText}%")
                    ->orWhere('address', 'like', "%{$qText}%")
                    ->orWhere('tagline', 'like', "%{$qText}%");
            });
        }

        if ($request->filled('city') && $request->city !== 'all') {
            $query->where('city', $request->city);
        }

        if ($request->filled('ground_type') && $request->ground_type !== 'all') {
            $query->where('ground_type', $request->ground_type);
        }

        if ($request->filled('max_price') && is_numeric($request->max_price)) {
            $query->where('base_rate_30min', '<=', (float) $request->max_price);
        }

        if ($request->filled('sport') && $request->sport !== 'all') {
            $sport = $request->string('sport')->toString();
            $query->whereJsonContains('sports', $sport);
        }

        $sort = $request->string('sort', 'recommended')->toString();
        match ($sort) {
            'price_low' => $query->orderBy('base_rate_30min', 'asc'),
            'price_high' => $query->orderBy('base_rate_30min', 'desc'),
            'rating' => $query->orderByDesc('published_reviews_avg_rating'),
            default => $query->latest('id'),
        };

        $turfs = $query->paginate(9)->withQueryString();
        $cities = Turf::where('status', 'approved')->whereNotNull('city')->distinct()->orderBy('city')->pluck('city');
        $favouriteIds = Auth::check() && Auth::user()->isCustomer()
            ? Auth::user()->favouriteTurfs()->pluck('turfs.id')->all()
            : [];

        return view('frontend.turfs', compact('turfs', 'cities', 'favouriteIds'));
    }

    public function showTurf(Turf $turf): View
    {
        $viewerOwnerId = current_owner()?->id;
        abort_unless($turf->status === 'approved' || ($viewerOwnerId && (int) $turf->owner_id === $viewerOwnerId), 404);

        $turf->load([
            'owner',
            'grounds' => fn ($q) => $q->where('is_active', true),
            'services' => fn ($q) => $q->where('status', 'published'),
            'publishedReviews.user',
        ]);

        $isFavourite = Auth::check() && Auth::user()->isCustomer()
            ? Auth::user()->favouriteTurfs()->where('turfs.id', $turf->id)->exists()
            : false;

        $slots = generate_30min_slots('06:00', '24:00');
        $avgRating = $turf->averageRating();

        return view('frontend.turf-detail', compact('turf', 'isFavourite', 'slots', 'avgRating'));
    }
}
