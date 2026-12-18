@extends('layouts.frontend')

@section('title', 'Explore Turfs')

@section('content')
    <section class="bg-white border-bottom py-4">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h3 mb-1">Explore Sports Turfs</h1>
                <p class="small text-muted mb-0">Filter verified cricket and football venues by city, sport, surface, and 30-minute pricing.</p>
            </div>
            <span class="small text-muted">{{ $turfs->total() }} verified venue{{ $turfs->total() === 1 ? '' : 's' }} available</span>
        </div>
    </section>

    <section class="py-4">
        <div class="container">
            <div class="row g-4">
                <!-- Left Filter Sidebar -->
                <aside class="col-lg-3">
                    @php
                        $activeFilterCount = collect(request()->only(['q', 'state', 'city', 'sport', 'ground_type', 'max_price']))
                            ->filter(fn ($value) => filled($value) && $value !== 'all')
                            ->count();
                    @endphp
                    <button class="btn btn-outline-secondary w-100 d-lg-none d-flex justify-content-between align-items-center mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#turfFilters" aria-expanded="{{ $activeFilterCount ? 'true' : 'false' }}" aria-controls="turfFilters">
                        <span><i class="bi bi-sliders me-2"></i>Filters &amp; sort</span>
                        @if ($activeFilterCount)
                            <span class="badge bg-success rounded-pill">{{ $activeFilterCount }} active</span>
                        @else
                            <i class="bi bi-chevron-down"></i>
                        @endif
                    </button>
                    <form method="GET" action="{{ route('turfs.index') }}" id="turfFilters" class="card filter-sidebar p-3 collapse d-lg-block {{ $activeFilterCount ? 'show' : '' }}" data-location-group data-states-url="{{ route('locations.states') }}" data-cities-url="{{ route('locations.cities') }}">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0 fw-semibold">Filters</h6>
                            <a href="{{ route('turfs.index') }}" class="small">Reset</a>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Search Venue</label>
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Name, area, city...">
                        </div>

                        @include('partials.location-fields', [
                            'withGroupWrapper' => false,
                            'stateName' => 'state',
                            'cityName' => 'city',
                            'stateId' => 'filter_state',
                            'cityId' => 'filter_city',
                            'stateValue' => request('state', 'all'),
                            'cityValue' => request('city', 'all'),
                            'stateEmptyValue' => 'all',
                            'cityEmptyValue' => 'all',
                            'stateEmptyLabel' => 'All States',
                            'cityEmptyLabel' => 'All Cities',
                            'allCitiesWhenEmpty' => true,
                            'extraCities' => $dbCities ?? [],
                            'labelClass' => 'form-label',
                            'selectSize' => 'form-select-sm',
                            'stateColClass' => 'mb-3',
                            'cityColClass' => 'mb-3',
                        ])

                        <div class="mb-3">
                            <label class="form-label">Sport</label>
                            <select name="sport" class="form-select form-select-sm">
                                <option value="all">All Sports</option>
                                @foreach (['Box Cricket', 'Football 5v5', 'Football 7v7', 'Badminton', 'Tennis'] as $sp)
                                    <option value="{{ $sp }}" @selected(request('sport') === $sp)>{{ $sp }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Surface Type</label>
                            <select name="ground_type" class="form-select form-select-sm">
                                <option value="all">All Surfaces</option>
                                @foreach (['Artificial Grass', 'Hybrid Turf', 'Natural Grass', 'Indoor Court'] as $gt)
                                    <option value="{{ $gt }}" @selected(request('ground_type') === $gt)>{{ $gt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Max Price / 30 min (₹)</label>
                            <input type="number" name="max_price" value="{{ request('max_price') }}" class="form-control form-control-sm" placeholder="e.g. 1200" min="0" step="50">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Sort By</label>
                            <select name="sort" class="form-select form-select-sm">
                                <option value="recommended" @selected(request('sort', 'recommended') === 'recommended')>Recommended</option>
                                <option value="price_low" @selected(request('sort') === 'price_low')>Price: Low to High</option>
                                <option value="price_high" @selected(request('sort') === 'price_high')>Price: High to Low</option>
                                <option value="rating" @selected(request('sort') === 'rating')>Highest Rated</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm w-100">Apply Filters</button>
                    </form>
                </aside>

                <!-- Venue Grid -->
                <div class="col-lg-9">
                    <div class="row g-4">
                        @forelse ($turfs as $turf)
                            @php
                                $avg = $turf->published_reviews_avg_rating ? number_format((float) $turf->published_reviews_avg_rating, 1) : 'New';
                                $todayHours = $turf->orderedWeeklyHours()[strtolower(now()->format('l'))];
                                $hoursLabel = $turf->open_247
                                    ? 'Open 24h'
                                    : (! empty($todayHours['is_closed']) ? 'Closed today' : 'Today ' . $todayHours['open'] . '–' . $todayHours['close']);
                                $isFav = in_array($turf->id, $favouriteIds, true);
                            @endphp
                            <div class="col-md-6 col-xl-4">
                                <div class="turf-card h-100 d-flex flex-column">
                                    <div class="turf-photo-wrap">
                                        <img src="{{ turf_photo_url($turf) }}" alt="{{ $turf->name }}">
                                        @auth
                                            @if (auth()->user()->isCustomer())
                                                <form method="POST" action="{{ route('customer.favourites.toggle', $turf) }}" class="position-absolute top-0 start-0 m-2">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm bg-white border shadow-sm px-2 py-1" title="{{ $isFav ? 'Remove Favourite' : 'Save Favourite' }}">
                                                        <i class="bi {{ $isFav ? 'bi-heart-fill text-danger' : 'bi-heart text-dark' }}"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endauth
                                        <span class="badge bg-white text-dark border position-absolute top-0 end-0 m-2">
                                            {{ $hoursLabel }}
                                        </span>
                                    </div>
                                    <div class="card-body p-3 d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <h6 class="fw-semibold mb-0">
                                                <a href="{{ route('turfs.show', $turf) }}" class="text-dark">{{ $turf->name }}</a>
                                            </h6>
                                            <span class="small fw-semibold text-nowrap">
                                                <i class="bi bi-star-fill star-rating me-1"></i>{{ $avg }}
                                            </span>
                                        </div>
                                        <p class="small text-muted mb-2">{{ $turf->city }}{{ $turf->ground_type ? ' • ' . $turf->ground_type : '' }}</p>
                                        <div class="d-flex flex-wrap gap-1 mb-3">
                                            @foreach (array_slice($turf->sports ?? [], 0, 2) as $sp)
                                                <span class="sport-badge">{{ $sp }}</span>
                                            @endforeach
                                        </div>
                                        <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center gap-2">
                                            <div class="turf-price text-nowrap">₹{{ number_format((float) $turf->base_rate_30min, 0) }} <small>/ 30m</small></div>
                                            <div class="d-flex gap-1">
                                                <a href="{{ route('turfs.book', $turf) }}" class="btn btn-primary btn-sm">Book</a>
                                                <a href="{{ route('turfs.show', $turf) }}" class="btn btn-outline-primary btn-sm">Details</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="card p-5 text-center">
                                    <h6 class="mb-1">No matching turfs found</h6>
                                    <p class="small text-muted mb-3">Try clearing your city or price filters to inspect all listed venues.</p>
                                    <div><a href="{{ route('turfs.index') }}" class="btn btn-outline-primary btn-sm">Clear Filters</a></div>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    @if ($turfs->hasPages())
                        <div class="mt-4">{{ $turfs->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
