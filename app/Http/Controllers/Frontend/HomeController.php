<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\PaymentGatewaySetting;
use App\Models\Plan;
use App\Models\Turf;
use App\Models\TurfInquiry;
use App\Services\LocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(LocationService $locations): View
    {
        $featuredTurfs = Turf::query()
            ->publishedForPublic()
            ->withCount(['grounds', 'publishedReviews'])
            ->withAvg('publishedReviews', 'rating')
            ->latest('id')
            ->take(6)
            ->get();

        $dbCities = Turf::query()->publishedForPublic()
            ->whereNotNull('city')
            ->distinct()
            ->pluck('city');

        $cities = collect($locations->cityNames(null))
            ->merge($dbCities)
            ->map(fn ($city) => trim((string) $city))
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $favouriteIds = Auth::check() && Auth::user()->isCustomer()
            ? Auth::user()->favouriteTurfs()->pluck('turfs.id')->all()
            : [];

        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('monthly_price')
            ->get();

        $razorpayEnabled = (bool) PaymentGatewaySetting::query()
            ->where('provider', 'razorpay')
            ->value('is_active');

        return view('frontend.home', compact(
            'featuredTurfs',
            'cities',
            'favouriteIds',
            'plans',
            'razorpayEnabled'
        ));
    }

    public function turfs(Request $request, LocationService $locations): View
    {
        $query = Turf::query()
            ->publishedForPublic()
            ->withCount(['grounds', 'services', 'publishedReviews'])
            ->withAvg('publishedReviews', 'rating');

        if ($request->filled('q')) {
            $qText = trim($request->string('q')->toString());
            $query->where(function ($sub) use ($qText) {
                $sub->where('name', 'like', "%{$qText}%")
                    ->orWhere('state', 'like', "%{$qText}%")
                    ->orWhere('city', 'like', "%{$qText}%")
                    ->orWhere('address', 'like', "%{$qText}%")
                    ->orWhere('tagline', 'like', "%{$qText}%");
            });
        }

        if ($request->filled('state') && $request->state !== 'all') {
            $query->where('state', $request->state);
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
        $dbCities = Turf::query()->publishedForPublic()->whereNotNull('city')->distinct()->pluck('city');
        $selectedState = $request->filled('state') && $request->state !== 'all' ? $request->string('state')->toString() : null;
        $cities = collect($locations->cityNames($selectedState))
            ->merge($selectedState ? [] : $dbCities)
            ->map(fn ($city) => trim((string) $city))
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $favouriteIds = Auth::check() && Auth::user()->isCustomer()
            ? Auth::user()->favouriteTurfs()->pluck('turfs.id')->all()
            : [];

        return view('frontend.turfs', compact('turfs', 'cities', 'dbCities', 'favouriteIds'));
    }

    public function showTurf(Turf $turf): View
    {
        $turf->loadMissing('owner');
        $viewerOwnerId = current_owner()?->id;
        $isPubliclyActive = $turf->status === 'approved' && $turf->hasActiveOwnerPlan();
        abort_unless($isPubliclyActive || ($viewerOwnerId && (int) $turf->owner_id === $viewerOwnerId), 404);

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

    public function submitContact(Request $request, Turf $turf): RedirectResponse
    {
        $turf->loadMissing('owner');
        $viewerOwnerId = current_owner()?->id;
        $isPubliclyActive = $turf->status === 'approved' && $turf->hasActiveOwnerPlan();
        abort_unless($isPubliclyActive || ($viewerOwnerId && (int) $turf->owner_id === $viewerOwnerId), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $inquiry = TurfInquiry::create([
            'turf_id' => $turf->id,
            'owner_id' => $turf->owner_id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'message' => $validated['message'],
            'status' => 'new',
        ]);

        if ($turf->owner && plan_allows('leads_enabled', $turf->owner)) {
            $primarySport = is_array($turf->sports) && ! empty($turf->sports[0])
                ? (string) $turf->sports[0]
                : 'Box Cricket';

            Lead::create([
                'owner_id' => $turf->owner_id,
                'turf_id' => $turf->id,
                'name' => $validated['name'],
                'phone' => ! empty($validated['phone']) ? substr($validated['phone'], 0, 30) : 'Not provided',
                'email' => $validated['email'],
                'sport_interest' => $primarySport,
                'source' => 'Turf Microsite',
                'stage' => 'new',
                'notes' => $validated['message'],
            ]);
        }

        activity_log(
            'turf.inquiry.submitted',
            "Visitor enquiry received for turf {$turf->name}",
            $inquiry,
            $turf->owner_id
        );

        return redirect()
            ->to(route('turfs.show', $turf) . '#contact')
            ->with('contact_success', 'Thank you! Your enquiry has been sent to ' . $turf->name . '.')
            ->with('success', 'Enquiry submitted successfully!');
    }
}
