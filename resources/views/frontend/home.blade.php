@extends('layouts.frontend')

@section('title', 'Discover & Manage Sports Turfs')

@section('content')
    <!-- Architectural Light Hero -->
    <section class="yt-hero-section">
        <div class="container py-2 py-lg-4">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="small fw-semibold text-uppercase mb-2" style="color: #0F7B56; letter-spacing: 0.08em;">
                        YourTurf Platform
                    </div>
                    <h1 class="yt-hero-title mb-3">
                        Find verified cricket and football turfs near you.
                    </h1>
                    <p class="yt-hero-subtitle mb-4">
                        Browse real-time venue facilities, transparent 30-minute pricing across 24 hours, and verified player reviews — or run your entire turf facility on one calm SaaS workspace.
                    </p>

                    <!-- Focused Search Bar -->
                    <form action="{{ route('turfs.index') }}" method="GET" class="p-2 bg-white border rounded-3 shadow-sm mb-4">
                        <div class="row g-2 align-items-center">
                            <div class="col-sm-5">
                                <input type="text" name="q" class="form-control border-0 bg-transparent" placeholder="Turf name or area...">
                            </div>
                            <div class="col-sm-4">
                                <select name="city" class="form-select border-0 bg-transparent">
                                    <option value="all">All Cities</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city }}">{{ $city }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-3 d-grid">
                                <button type="submit" class="btn btn-primary">Search</button>
                            </div>
                        </div>
                    </form>

                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <a href="{{ route('turfs.index') }}" class="btn btn-outline-dark">
                            Explore Turfs <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        @guest
                            <a href="{{ route('register') }}" class="small fw-semibold text-decoration-none">
                                List your turf on YourTurf &rarr;
                            </a>
                        @endguest
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="yt-hero-image-frame">
                        <img src="{{ asset('images/turf-hero-pitch.jpg') }}" alt="Floodlit 7v7 Football & Box Cricket Arena">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Approved Venues -->
    <section class="py-5">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
                <div>
                    <h2 class="h4 mb-1">Featured Venues</h2>
                    <p class="text-muted small mb-0">Approved cricket cages and football pitches with verified amenities and transparent 30-minute rates.</p>
                </div>
                <a href="{{ route('turfs.index') }}" class="small fw-semibold">View all venues &rarr;</a>
            </div>

            <div class="row g-4">
                @forelse ($featuredTurfs as $turf)
                    @php
                        $avgRating = $turf->published_reviews_avg_rating ? number_format((float) $turf->published_reviews_avg_rating, 1) : 'New';
                    @endphp
                    <div class="col-md-6 col-lg-4">
                        <div class="turf-card h-100 d-flex flex-column">
                            <div class="turf-photo-wrap">
                                <img src="{{ turf_photo_url($turf) }}" alt="{{ $turf->name }}">
                                <span class="badge bg-white text-dark border position-absolute top-0 end-0 m-2 small">
                                    {{ $turf->open_247 ? 'Open 24h' : '06:00 – 24:00' }}
                                </span>
                            </div>
                            <div class="card-body p-3 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <h4 class="fw-semibold mb-0">
                                        <a href="{{ route('turfs.show', $turf) }}" class="text-dark">{{ $turf->name }}</a>
                                    </h4>
                                    <span class="small fw-semibold text-nowrap">
                                        <i class="bi bi-star-fill star-rating me-1"></i>{{ $avgRating }}
                                    </span>
                                </div>
                                <p class="small text-muted mb-2">{{ $turf->address ?: $turf->city }} &bull; {{ $turf->city }}</p>
                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    @foreach (array_slice($turf->sports ?? [], 0, 3) as $sport)
                                        <span class="sport-badge">{{ $sport }}</span>
                                    @endforeach
                                </div>
                                <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center gap-2">
                                    <div class="turf-price">₹{{ number_format((float) $turf->base_rate_30min, 0) }} <small>/ 30 min</small></div>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('turfs.book', $turf) }}" class="btn btn-primary btn-sm">Book</a>
                                        <a href="{{ route('turfs.show', $turf) }}" class="btn btn-outline-primary btn-sm">View</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card p-5 text-center">
                            <p class="text-muted mb-2">Approved sports venues will appear here once published by venue owners.</p>
                            <div><a href="{{ route('register') }}" class="btn btn-primary btn-sm">Register a Turf Venue</a></div>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Editorial Showcase Banner -->
    <section class="bg-white border-top py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="p-3">
                        <div class="text-muted small fw-semibold text-uppercase mb-2">01 / For Players</div>
                        <h5 class="mb-2">Free Forever Player Panel</h5>
                        <p class="small text-muted mb-0">Create a complimentary account to bookmark favourite grounds, post verified match reviews, and track support requests.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 border-start-md">
                        <div class="text-muted small fw-semibold text-uppercase mb-2">02 / Transparent Pricing</div>
                        <h5 class="mb-2">Clear 30-Minute Increments</h5>
                        <p class="small text-muted mb-0">Inspect weekday, evening floodlight peak rates, and weekend charges cleanly on a 24-hour clock before locking slots.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 border-start-md">
                        <div class="text-muted small fw-semibold text-uppercase mb-2">03 / For Venue Owners</div>
                        <h5 class="mb-2">Built for Commercial Arenas</h5>
                        <p class="small text-muted mb-0">Multi-tenant venue wizard, ground quotas, staff shifts, dynamic checkout forms, promo coupons, and lead pipeline CRM.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
