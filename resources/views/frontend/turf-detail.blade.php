@extends('layouts.frontend')

@section('title', $turf->name)

@section('content')
    <section class="bg-white border-bottom py-4">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-2">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('turfs.index') }}">Explore Turfs</a></li>
                    <li class="breadcrumb-item active">{{ $turf->name }}</li>
                </ol>
            </nav>

            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <h1 class="h2 mb-1">{{ $turf->name }}</h1>
                    <p class="text-muted small mb-0">
                        {{ $turf->address }}, {{ $turf->city }}, {{ $turf->state }}
                        &bull; {{ $turf->ground_type }} &bull; Up to {{ $turf->capacity }} players
                        @if ($avgRating > 0)
                            &bull; <strong class="text-dark"><i class="bi bi-star-fill star-rating me-1"></i>{{ number_format($avgRating, 1) }}</strong> ({{ $turf->publishedReviews->count() }} reviews)
                        @endif
                    </p>
                </div>

                <div class="d-flex gap-2">
                    @auth
                        @if (auth()->user()->isCustomer())
                            <form method="POST" action="{{ route('customer.favourites.toggle', $turf) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $isFavourite ? 'btn-outline-danger' : 'btn-outline-secondary' }}">
                                    <i class="bi {{ $isFavourite ? 'bi-heart-fill text-danger' : 'bi-heart' }} me-1"></i>
                                    {{ $isFavourite ? 'Saved' : 'Save Turf' }}
                                </button>
                            </form>
                            <a href="{{ route('customer.reviews.index') }}" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-star me-1"></i>Write Review
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">Sign in to Save or Review</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <section class="py-4">
        <div class="container">
            <div class="row g-4">
                <!-- Left Column: Photos, Grounds, Services & Reviews -->
                <div class="col-lg-8">
                    <div class="card overflow-hidden mb-4">
                        <div style="aspect-ratio: 16 / 8; background: #E5E7EB;">
                            <img src="{{ turf_photo_url($turf) }}" alt="{{ $turf->name }}" class="w-100 h-100 object-fit-cover">
                        </div>
                        <div class="card-body p-4">
                            @if ($turf->tagline || $turf->description)
                                <h5 class="mb-2">About Venue</h5>
                                @if ($turf->tagline)
                                    <p class="fw-medium mb-1">{{ $turf->tagline }}</p>
                                @endif
                                @if ($turf->description)
                                    <p class="small text-muted mb-3">{{ $turf->description }}</p>
                                @endif
                            @endif

                            <div class="row g-3 small">
                                <div class="col-md-6">
                                    <div class="text-muted fw-semibold mb-2">Sports Available</div>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach (($turf->sports ?? []) as $sport)
                                            <span class="sport-badge">{{ $sport }}</span>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-muted fw-semibold mb-2">Amenities</div>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach (($turf->amenities ?? []) as $amenity)
                                            <span class="amenity-badge">{{ $amenity }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Grounds & Pitches -->
                    @if ($turf->grounds->isNotEmpty())
                        <div class="card mb-4">
                            <div class="card-header">Grounds &amp; Courts</div>
                            <div class="table-responsive">
                                <table class="table table-turfsaas mb-0 align-middle">
                                    <thead><tr><th>Ground</th><th>Sport</th><th>Size</th><th>Capacity</th><th>30-Min Rate</th></tr></thead>
                                    <tbody>
                                        @foreach ($turf->grounds as $ground)
                                            <tr>
                                                <td class="fw-semibold">{{ $ground->name }}</td>
                                                <td><span class="sport-badge">{{ $ground->sport_type }}</span></td>
                                                <td class="small text-muted">{{ $ground->size_label ?: '—' }}</td>
                                                <td>{{ $ground->capacity }} players</td>
                                                <td class="fw-semibold">₹{{ number_format((float) $ground->slot_rate_30min, 0) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <!-- Published Packages / Services -->
                    @if ($turf->services->isNotEmpty())
                        <div class="card mb-4">
                            <div class="card-header">Available Service Packages</div>
                            <div class="table-responsive">
                                <table class="table table-turfsaas mb-0 align-middle">
                                    <thead><tr><th>Package</th><th>Duration</th><th>Price</th></tr></thead>
                                    <tbody>
                                        @foreach ($turf->services as $service)
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold">{{ $service->title }}</div>
                                                    @if ($service->description)
                                                        <small class="text-muted">{{ $service->description }}</small>
                                                    @endif
                                                </td>
                                                <td>{{ $service->duration_minutes }} mins ({{ $service->slotCount() }} slots)</td>
                                                <td class="fw-semibold">{{ format_currency($service->price) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <!-- Player Reviews -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>Verified Player Reviews ({{ $turf->publishedReviews->count() }})</span>
                            @if ($avgRating > 0)
                                <span class="small fw-semibold"><i class="bi bi-star-fill star-rating me-1"></i>{{ number_format($avgRating, 1) }} / 5.0</span>
                            @endif
                        </div>
                        <div class="card-body p-4">
                            @forelse ($turf->publishedReviews as $rev)
                                <div class="{{ !$loop->last ? 'pb-3 mb-3 border-bottom' : '' }}">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <div>
                                            <span class="fw-semibold">{{ $rev->user?->name ?? 'Player' }}</span>
                                            @if ($rev->title)
                                                <span class="text-muted small ms-1">&bull; {{ $rev->title }}</span>
                                            @endif
                                        </div>
                                        <span class="small star-rating">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <i class="bi {{ $i <= $rev->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                                            @endfor
                                        </span>
                                    </div>
                                    <p class="small text-secondary mb-1">{{ $rev->comment }}</p>
                                    <small class="text-muted">{{ $rev->match_date?->format('d M Y') ?? $rev->created_at?->format('d M Y') }}</small>
                                </div>
                            @empty
                                <p class="small text-muted mb-0">No reviews yet. Be the first player to review {{ $turf->name }}.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Right Column: Pricing Tiers & 24h Schedule -->
                <div class="col-lg-4">
                    <div class="card p-4 mb-4">
                        <div class="text-muted small fw-semibold text-uppercase mb-2">30-Min Slot Pricing</div>
                        <div class="d-flex justify-content-between align-items-baseline mb-3">
                            <span class="h4 fw-bold mb-0 tabular-nums">₹{{ number_format((float) $turf->base_rate_30min, 0) }}</span>
                            <span class="small text-muted">per 30-min base slot</span>
                        </div>
                        <div class="small border-top pt-3 d-grid gap-2 mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Peak Hours ({{ sprintf('%02d:00–%02d:00', $turf->peak_start_hour, $turf->peak_end_hour) }})</span>
                                <strong class="tabular-nums">₹{{ number_format((float) $turf->peak_rate_30min, 0) }}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Weekend Rate</span>
                                <strong class="tabular-nums">₹{{ number_format((float) $turf->weekend_rate_30min, 0) }}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Advance Required</span>
                                <strong>{{ $turf->advance_percent }}%</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Cancellation Cutoff</span>
                                <strong>{{ $turf->cancellation_hours }} hours prior</strong>
                            </div>
                        </div>

                        <a href="{{ route('turfs.book', $turf) }}" class="btn btn-primary w-100 py-2 mb-2">
                            <i class="bi bi-calendar2-check me-1"></i>Book Available Slots
                        </a>
                        <div class="small text-muted text-center">
                            Slot interval: <strong>{{ $turf->slotDurationLabel() }}</strong> &bull; Instant seat-map selection
                        </div>
                    </div>

                    <div class="card p-4">
                        <h6 class="mb-3">Daily Operating Hours (24h)</h6>
                        @if ($turf->open_247)
                            <span class="badge badge-active mb-2">Open 24×7 (00:00 – 24:00)</span>
                        @endif
                        <div class="small d-grid gap-2">
                            @foreach (($turf->weekly_hours ?? \App\Models\Turf::defaultWeeklyHours()) as $day => $row)
                                <div class="d-flex justify-content-between border-bottom pb-1">
                                    <span class="text-capitalize text-muted">{{ $day }}</span>
                                    <span class="fw-medium tabular-nums">
                                        {{ !empty($row['is_closed']) ? 'Closed' : ($row['open'] . ' – ' . $row['close']) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
