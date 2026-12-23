@extends('layouts.turf-microsite')

@section('title', ($turf->banner_title ?: $turf->name) . ' — ' . $turf->city)

@section('content')
    @php
        $bannerTitle = $turf->banner_title ?: $turf->name;
        $bannerSubtitle = $turf->banner_subtitle ?: ($turf->tagline ?: ($turf->description ?: 'Premium floodlit turf surface with instant online 30-minute slot booking.'));
        $galleryUrls = $turf->galleryPhotoUrls();
        $socialLinks = $turf->resolvedSocialLinks();
        $mapEmbedUrl = $turf->resolvedMapEmbedUrl();
        $contactPhone = $turf->resolvedContactPhone();
        $contactEmail = $turf->resolvedContactEmail();
        $openHoursLabel = $turf->open_247 ? 'Open 24×7' : 'Daily Slots';
    @endphp

    <!-- =========================================================
         SECTION 1: HERO BANNER
         ========================================================= -->
    <section id="banner" class="microsite-hero">
        <div class="microsite-hero-media">
            <img src="{{ $turf->bannerImageUrl() }}" alt="{{ $bannerTitle }}">
        </div>
        <div class="microsite-hero-scrim"></div>
        <div class="microsite-hero-grid"></div>

        <div class="container microsite-hero-inner">
            <div class="row align-items-end g-4">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="hero-eyebrow">
                            <i class="bi bi-geo-alt-fill"></i>
                            {{ $turf->city }}, {{ $turf->state }}
                        </span>
                        <span class="hero-eyebrow" style="background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.2);">
                            {{ $turf->ground_type }} &bull; {{ $openHoursLabel }}
                        </span>
                    </div>

                    <h1 class="hero-title mb-3">{{ $bannerTitle }}</h1>

                    <p class="hero-subtitle mb-4">{{ $bannerSubtitle }}</p>

                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <a href="#booking" class="btn btn-turf-primary btn-lg px-4 py-2">
                            <i class="bi bi-calendar2-check me-2"></i>Book Slots &amp; Pricing
                        </a>
                        <a href="#portfolio" class="btn btn-turf-outline-light btn-lg px-4 py-2">
                            <i class="bi bi-images me-2"></i>View Gallery
                        </a>
                        @auth
                            @if (auth()->user()->isCustomer())
                                <form method="POST" action="{{ route('customer.favourites.toggle', $turf) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-turf-outline-light btn-lg px-3 py-2" title="{{ $isFavourite ? 'Remove from saved' : 'Save turf' }}">
                                        <i class="bi {{ $isFavourite ? 'bi-heart-fill text-danger' : 'bi-heart' }} me-1"></i>
                                        {{ $isFavourite ? 'Saved' : 'Save' }}
                                    </button>
                                </form>
                            @endif
                        @endauth
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="hero-stat-strip">
                        <div class="row g-3 text-start">
                            <div class="col-6 border-end border-light border-opacity-10">
                                <div class="hero-stat-label">Starting From</div>
                                <div class="hero-stat-val tabular-nums">₹{{ number_format((float) $turf->base_rate_30min, 0) }}</div>
                                <div class="small text-white-50">per 30-min slot</div>
                            </div>
                            <div class="col-6">
                                <div class="hero-stat-label">Player Capacity</div>
                                <div class="hero-stat-val tabular-nums">{{ $turf->capacity }}</div>
                                <div class="small text-white-50">
                                    @if ($avgRating > 0)
                                        <i class="bi bi-star-fill text-warning me-1"></i>{{ number_format($avgRating, 1) }} Rated
                                    @else
                                        {{ $turf->grounds->count() ?: 1 }} Active Ground{{ ($turf->grounds->count() ?: 1) > 1 ? 's' : '' }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         SECTION 2: BOOKING & VENUE DETAILS (WITH STICKY SIDEBAR)
         ========================================================= -->
    <section id="booking" class="microsite-section">
        <div class="container">
            <div class="row g-4 align-items-start">
                <!-- Left Column: Venue Details, Grounds & Verified Reviews -->
                <div class="col-lg-8">
                    <div class="venue-card overflow-hidden mb-4" data-reveal>
                        <div class="p-4 p-lg-4 border-bottom bg-white">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                                <div>
                                    <span class="section-kicker mb-2">Venue Overview</span>
                                    <h2 class="h3 fw-bold mb-1">{{ $turf->name }}</h2>
                                    <p class="text-muted small mb-0">
                                        <i class="bi bi-geo-alt me-1"></i>{{ $turf->address }}, {{ $turf->city }}, {{ $turf->state }}
                                        &bull; {{ $turf->ground_type }} &bull; Up to {{ $turf->capacity }} players
                                        @if ($avgRating > 0)
                                            &bull; <strong class="text-dark"><i class="bi bi-star-fill text-warning me-1"></i>{{ number_format($avgRating, 1) }}</strong> ({{ $turf->publishedReviews->count() }} reviews)
                                        @endif
                                    </p>
                                </div>
                                <div class="d-flex gap-2">
                                    @auth
                                        @if (auth()->user()->isCustomer())
                                            <a href="{{ route('customer.reviews.index') }}" class="btn btn-outline-secondary btn-sm">
                                                <i class="bi bi-star me-1"></i>Write Review
                                            </a>
                                        @endif
                                    @else
                                        <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">Sign in to Save or Review</a>
                                    @endauth
                                </div>
                            </div>
                        </div>

                        <div class="p-4">
                            @if ($turf->tagline || $turf->description)
                                <h5 class="fw-bold mb-2">About Venue</h5>
                                @if ($turf->tagline)
                                    <p class="fw-medium mb-1">{{ $turf->tagline }}</p>
                                @endif
                                @if ($turf->description)
                                    <p class="small text-muted mb-4">{{ $turf->description }}</p>
                                @endif
                            @endif

                            <div class="row g-4 small">
                                <div class="col-md-6">
                                    <div class="text-muted fw-semibold text-uppercase mb-2" style="font-size: 0.74rem; letter-spacing: 0.06em;">Sports Available</div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @forelse (($turf->sports ?? []) as $sport)
                                            <span class="micro-sport-pill"><i class="bi bi-trophy"></i>{{ $sport }}</span>
                                        @empty
                                            <span class="text-muted">Multiple Turf Sports</span>
                                        @endforelse
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-muted fw-semibold text-uppercase mb-2" style="font-size: 0.74rem; letter-spacing: 0.06em;">Amenities</div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @forelse (($turf->amenities ?? []) as $amenity)
                                            <span class="micro-amenity-pill"><i class="bi bi-check2-circle"></i>{{ $amenity }}</span>
                                        @empty
                                            <span class="text-muted">Standard Match Facilities</span>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Grounds & Courts -->
                    @if ($turf->grounds->isNotEmpty())
                        <div class="venue-card mb-4 overflow-hidden" data-reveal>
                            <div class="venue-card-header d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-grid-3x3-gap me-2" style="color: var(--turf-primary-text, var(--turf-primary));"></i>Grounds &amp; Courts</span>
                                <span class="badge bg-light text-dark border">{{ $turf->grounds->count() }} Active</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table mb-0 align-middle">
                                    <thead class="table-light">
                                        <tr class="small text-muted">
                                            <th>Ground</th>
                                            <th>Sport</th>
                                            <th>Size</th>
                                            <th>Capacity</th>
                                            <th>30-Min Rate</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($turf->grounds as $ground)
                                            <tr>
                                                <td class="fw-semibold">{{ $ground->name }}</td>
                                                <td><span class="micro-sport-pill">{{ $ground->sport_type }}</span></td>
                                                <td class="small text-muted">{{ $ground->size_label ?: '—' }}</td>
                                                <td class="small">{{ $ground->capacity }} players</td>
                                                <td class="fw-bold tabular-nums">₹{{ number_format((float) $ground->slot_rate_30min, 0) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <!-- Verified Player Reviews -->
                    <div class="venue-card overflow-hidden" data-reveal>
                        <div class="venue-card-header d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-chat-quote me-2" style="color: var(--turf-primary-text, var(--turf-primary));"></i>Verified Player Reviews ({{ $turf->publishedReviews->count() }})</span>
                            @if ($avgRating > 0)
                                <span class="small fw-semibold"><i class="bi bi-star-fill text-warning me-1"></i>{{ number_format($avgRating, 1) }} / 5.0</span>
                            @endif
                        </div>
                        <div class="p-4">
                            @forelse ($turf->publishedReviews as $rev)
                                <div class="{{ !$loop->last ? 'pb-3 mb-3 border-bottom' : '' }}">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <div>
                                            <span class="fw-semibold">{{ $rev->user?->name ?? 'Player' }}</span>
                                            @if ($rev->title)
                                                <span class="text-muted small ms-1">&bull; {{ $rev->title }}</span>
                                            @endif
                                        </div>
                                        <span class="small text-warning">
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

                <!-- Right Column: Sticky Pricing Tiers & 24h Schedule Sidebar -->
                <div class="col-lg-4">
                    <div class="booking-sidebar-sticky">
                        <div class="venue-card overflow-hidden mb-4" data-reveal>
                            <div class="booking-price-banner">
                                <div class="small text-uppercase fw-semibold opacity-75 mb-1" style="letter-spacing: 0.06em;">30-Min Slot Pricing</div>
                                <div class="d-flex justify-content-between align-items-baseline">
                                    <span class="h2 fw-bold mb-0 tabular-nums">₹{{ number_format((float) $turf->base_rate_30min, 0) }}</span>
                                    <span class="small opacity-75">per 30-min base slot</span>
                                </div>
                            </div>

                            <div class="p-4">
                                <div class="small d-grid gap-2 mb-4">
                                    <div class="d-flex justify-content-between pb-2 border-bottom">
                                        <span class="text-muted">Peak Hours ({{ sprintf('%02d:00–%02d:00', $turf->peak_start_hour, $turf->peak_end_hour) }})</span>
                                        <strong class="tabular-nums">₹{{ number_format((float) $turf->peak_rate_30min, 0) }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between pb-2 border-bottom">
                                        <span class="text-muted">Weekend Rate</span>
                                        <strong class="tabular-nums">₹{{ number_format((float) $turf->weekend_rate_30min, 0) }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between pb-2 border-bottom">
                                        <span class="text-muted">Advance Required</span>
                                        <strong>{{ $turf->advance_percent }}%</strong>
                                    </div>
                                    @if ($turf->offline_payment_enabled && $turf->onArrivalMinPercent() > 0)
                                        <div class="d-flex justify-content-between pb-2 border-bottom">
                                            <span class="text-muted">On-Arrival Min Deposit</span>
                                            <strong style="color: var(--turf-primary-text, var(--turf-primary));">{{ $turf->onArrivalMinPercent() }}% online token</strong>
                                        </div>
                                    @endif
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Cancellation Cutoff</span>
                                        <strong>{{ $turf->cancellation_hours }} hours prior</strong>
                                    </div>
                                </div>

                                <a href="{{ route('turfs.book', $turf) }}" class="btn btn-turf-primary w-100 py-2 mb-2">
                                    <i class="bi bi-calendar2-check me-1"></i>Book Available Slots
                                </a>
                                <div class="small text-muted text-center">
                                    Slot interval: <strong>{{ $turf->slotDurationLabel() }}</strong> &bull; Instant seat-map selection
                                </div>
                            </div>
                        </div>

                        <div class="venue-card p-4" data-reveal>
                            <h6 class="fw-bold mb-3 d-flex justify-content-between align-items-center">
                                <span>Daily Operating Hours (24h)</span>
                                @if ($turf->open_247)
                                    <span class="badge rounded-pill" style="background: rgba(var(--turf-primary-rgb), 0.14); color: var(--turf-primary-text, var(--turf-primary));">24×7</span>
                                @endif
                            </h6>
                            <div class="small d-grid gap-2">
                                @foreach ($turf->orderedWeeklyHours() as $day => $row)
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
        </div>
    </section>

    <!-- =========================================================
         SECTION 3: SERVICES & PACKAGES
         ========================================================= -->
    <section id="services" class="microsite-section microsite-section--stone">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4" data-reveal>
                <div>
                    <span class="section-kicker mb-2">Services &amp; Packages</span>
                    <h2 class="section-heading mb-0">Match Sessions &amp; Custom Packages</h2>
                </div>
                <a href="{{ route('turfs.book', $turf) }}" class="btn btn-turf-primary px-4 py-2">
                    <i class="bi bi-clock-history me-1"></i>Check Live Slot Availability
                </a>
            </div>

            <div class="row g-4">
                @if ($turf->services->isNotEmpty())
                    @foreach ($turf->services as $service)
                        <div class="col-md-6 col-lg-4" data-reveal>
                            <article class="service-showcase-card">
                                <div class="service-media-wrap">
                                    @if ($service->featured_image)
                                        <img src="{{ $turf->resolveMediaUrl($service->featured_image) }}" alt="{{ $service->title }}">
                                    @else
                                        <div class="service-icon-fallback">
                                            <i class="bi bi-trophy"></i>
                                        </div>
                                    @endif
                                </div>
                                <div class="p-4 d-flex flex-column flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <span class="badge bg-light text-dark border small">
                                            {{ $service->duration_minutes }} mins &bull; {{ $service->slotCount() }} slot{{ $service->slotCount() > 1 ? 's' : '' }}
                                        </span>
                                        <span class="service-price-chip tabular-nums">{{ format_currency($service->price) }}</span>
                                    </div>
                                    <h5 class="fw-bold mb-2">{{ $service->title }}</h5>
                                    <p class="small text-muted mb-4 flex-grow-1">
                                        {{ $service->description ?: 'Dedicated ground session with match lighting, drinking water access and instant confirmation.' }}
                                    </p>
                                    <a href="{{ route('turfs.book', ['turf' => $turf, 'service_id' => $service->id]) }}" class="btn btn-turf-primary w-100 py-2">
                                        Book This Package <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                @else
                    @php
                        $fallbackOfferings = [
                            [
                                'icon' => 'bi-lightning-charge',
                                'title' => 'Standard Match Slots',
                                'duration' => $turf->slotDurationLabel() . ' Base',
                                'price' => '₹' . number_format((float) $turf->base_rate_30min, 0),
                                'desc' => 'Reserve multi-slot continuous playtime on any available pitch with instant confirmation.',
                            ],
                            [
                                'icon' => 'bi-moon-stars',
                                'title' => 'Prime Floodlit Evening Hours',
                                'duration' => sprintf('%02d:00–%02d:00', $turf->peak_start_hour, $turf->peak_end_hour),
                                'price' => '₹' . number_format((float) $turf->peak_rate_30min, 0),
                                'desc' => 'High-lumen LED match lighting designed for crisp evening cricket and fast-paced football.',
                            ],
                            [
                                'icon' => 'bi-people',
                                'title' => 'Weekend & Corporate Leagues',
                                'duration' => 'Flexible Multi-Hour',
                                'price' => '₹' . number_format((float) $turf->weekend_rate_30min, 0),
                                'desc' => 'Book extended weekend matches, knockouts, and team meetups up to ' . $turf->capacity . ' players.',
                            ],
                        ];
                    @endphp
                    @foreach ($fallbackOfferings as $item)
                        <div class="col-md-6 col-lg-4" data-reveal>
                            <article class="service-showcase-card">
                                <div class="service-media-wrap">
                                    <div class="service-icon-fallback">
                                        <i class="bi {{ $item['icon'] }}"></i>
                                    </div>
                                </div>
                                <div class="p-4 d-flex flex-column flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <span class="badge bg-light text-dark border small">{{ $item['duration'] }}</span>
                                        <span class="service-price-chip tabular-nums">{{ $item['price'] }}</span>
                                    </div>
                                    <h5 class="fw-bold mb-2">{{ $item['title'] }}</h5>
                                    <p class="small text-muted mb-4 flex-grow-1">{{ $item['desc'] }}</p>
                                    <a href="{{ route('turfs.book', $turf) }}" class="btn btn-turf-primary w-100 py-2">
                                        Book Now <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </section>

    <!-- =========================================================
         SECTION 4: PORTFOLIO & GALLERY (LIGHTGALLERY)
         ========================================================= -->
    @php
        $totalPhotos = count($galleryUrls);
        $visiblePhotos = array_slice($galleryUrls, 0, 5);
        $extraPhotos = array_slice($galleryUrls, 5);
        $extraCount = count($extraPhotos);
        $bentoCount = max(1, count($visiblePhotos));
    @endphp
    <section id="portfolio" class="microsite-section">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4" data-reveal>
                <div>
                    <span class="section-kicker mb-2">Portfolio</span>
                    <h2 class="section-heading mb-1">Venue Gallery &amp; Pitch Atmosphere</h2>
                    <p class="text-muted small mb-0">Explore all {{ $totalPhotos }} high-resolution venue photos in interactive fullscreen view.</p>
                </div>
                <button type="button" id="openAllGalleryBtn" class="btn btn-outline-dark btn-sm px-3 py-2 fw-semibold">
                    <i class="bi bi-images me-1" style="color: var(--turf-primary-text, var(--turf-primary));"></i>All {{ $totalPhotos }} Photos
                </button>
            </div>

            <div id="turfLightGallery" class="portfolio-bento portfolio-bento--{{ $bentoCount }}" data-reveal>
                @foreach ($visiblePhotos as $index => $photoUrl)
                    @php
                        $isMoreTile = $index === 4 && $extraCount > 0;
                    @endphp
                    <a href="{{ $photoUrl }}"
                       data-src="{{ $photoUrl }}"
                       data-thumb="{{ $photoUrl }}"
                       data-sub-html="<h4>{{ e($turf->name) }}</h4><p>{{ e($turf->city) }} &bull; Photo {{ $index + 1 }} of {{ $totalPhotos }}</p>"
                       class="portfolio-tile lg-gallery-item {{ $isMoreTile ? 'portfolio-tile--more' : '' }}">
                        <img src="{{ $photoUrl }}" alt="{{ $turf->name }} gallery photo {{ $index + 1 }}" loading="lazy">
                        @if ($isMoreTile)
                            <div class="portfolio-more-scrim">
                                <span class="portfolio-more-count">+{{ $extraCount }} More</span>
                                <span class="portfolio-more-label">
                                    <i class="bi bi-grid-3x3-gap-fill"></i>View All {{ $totalPhotos }} Photos
                                </span>
                            </div>
                        @else
                            <div class="portfolio-overlay">
                                <div>
                                    <div class="small fw-semibold">{{ $turf->name }}</div>
                                    <div style="font-size: 0.72rem; opacity: 0.8;">Open Lightbox</div>
                                </div>
                                <span class="portfolio-zoom-pill">
                                    <i class="bi bi-arrows-fullscreen"></i>
                                </span>
                            </div>
                        @endif
                    </a>
                @endforeach

                @foreach ($extraPhotos as $extraIdx => $photoUrl)
                    <a href="{{ $photoUrl }}"
                       data-src="{{ $photoUrl }}"
                       data-thumb="{{ $photoUrl }}"
                       data-sub-html="<h4>{{ e($turf->name) }}</h4><p>{{ e($turf->city) }} &bull; Photo {{ $extraIdx + 6 }} of {{ $totalPhotos }}</p>"
                       class="lg-gallery-item d-none"
                       aria-hidden="true"
                       tabindex="-1"></a>
                @endforeach
            </div>
        </div>
    </section>

    <!-- =========================================================
         SECTION 5: CONTACT FORM (LEFT) + LOCATION & SOCIALS (RIGHT)
         ========================================================= -->
    <section id="contact" class="microsite-section microsite-section--stone">
        <div class="container">
            <div class="mb-4" data-reveal>
                <span class="section-kicker mb-2">Get In Touch</span>
                <h2 class="section-heading mb-1">Venue Enquiries &amp; Directions</h2>
                <p class="text-muted small mb-0">Planning a corporate tournament, academy training batch, or group booking? Send an enquiry directly to the venue team.</p>
            </div>

            <div class="row g-4 align-items-stretch">
                <!-- Left Side: Contact Form -->
                <div class="col-lg-6" data-reveal>
                    <div class="venue-card p-4 p-lg-4 h-100">
                        <h4 class="fw-bold mb-1">Send a Direct Message</h4>
                        <p class="small text-muted mb-4">Your enquiry goes directly to {{ $turf->owner?->business_name ?: $turf->name }}.</p>

                        @if (session('contact_success'))
                            <div class="alert alert-success d-flex align-items-center gap-2 mb-4" role="alert">
                                <i class="bi bi-check-circle-fill fs-5"></i>
                                <div>{{ session('contact_success') }}</div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('turfs.contact', $turf) }}" class="yt-enquiry-form"
                              data-ajax-form data-swal-button-class="btn btn-turf-primary px-4">
                            @csrf
                            <div class="alert small mb-3 {{ $errors->any() ? 'alert-danger' : 'd-none' }}" data-form-status role="alert" aria-live="polite">
                                @if ($errors->any())
                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the highlighted fields and try again.
                                @endif
                            </div>

                            {{-- Honeypot: hidden from people, ignored by validation, rejected by the server if filled. --}}
                            <div class="yt-hp-wrap" aria-hidden="true">
                                <label for="contactWebsite">Leave this field empty</label>
                                <input type="text" id="contactWebsite" name="website" class="yt-hp" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="contactName" class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" id="contactName" name="name" class="form-control @error('name') is-invalid @enderror"
                                           value="{{ old('name', auth()->user()?->name) }}" placeholder="e.g. Rohan Patel"
                                           autocomplete="name" minlength="2" maxlength="120" required>
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="contactPhone" class="form-label small fw-semibold">Phone / WhatsApp <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="tel" id="contactPhone" name="phone" class="form-control @error('phone') is-invalid @enderror"
                                           value="{{ old('phone', auth()->user()?->phone) }}" placeholder="+91 98765 43210"
                                           autocomplete="tel" inputmode="tel" maxlength="20">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="contactEmail" class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" id="contactEmail" name="email" class="form-control @error('email') is-invalid @enderror"
                                           value="{{ old('email', auth()->user()?->email) }}" placeholder="player@example.com"
                                           autocomplete="email" maxlength="160" required>
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-baseline">
                                        <label for="contactMessage" class="form-label small fw-semibold">Message / Requirements <span class="text-danger">*</span></label>
                                        <small class="text-muted" data-char-count-for="contactMessage"></small>
                                    </div>
                                    <textarea id="contactMessage" name="message" rows="4" class="form-control @error('message') is-invalid @enderror"
                                              placeholder="Tell us about your preferred match date, hours, tournament size, or equipment needs..."
                                              minlength="10" maxlength="2000" required>{{ old('message') }}</textarea>
                                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 pt-1">
                                    <button type="submit" class="btn btn-turf-primary w-100 py-2">
                                        <i class="bi bi-send me-2"></i>Submit Enquiry
                                    </button>
                                    <p class="small text-muted text-center mt-2 mb-0">We only share your details with {{ $turf->name }}.</p>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Right Side: Location Map, Contact Details & Social Media Links -->
                <div class="col-lg-6" data-reveal>
                    <div class="venue-card p-4 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h4 class="fw-bold mb-0">Location &amp; Socials</h4>
                                <small class="text-muted">{{ $turf->city }}, {{ $turf->state }}</small>
                            </div>
                            @php
                                $externalMapUrl = $turf->map_link ?: ('https://maps.google.com/?q=' . rawurlencode(trim($turf->name . ' ' . $turf->address . ' ' . $turf->city)));
                            @endphp
                            <a href="{{ $externalMapUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-box-arrow-up-right me-1"></i>Open Maps
                            </a>
                        </div>

                        @if ($mapEmbedUrl)
                            <div class="mb-4">
                                <iframe class="contact-map-frame"
                                        src="{{ $mapEmbedUrl }}"
                                        loading="lazy"
                                        referrerpolicy="no-referrer-when-downgrade"
                                        title="{{ $turf->name }} Location Map"
                                        allowfullscreen></iframe>
                            </div>
                        @endif

                        <div class="row g-3 small mb-4">
                            <div class="col-12">
                                <div class="d-flex align-items-start gap-2">
                                    <i class="bi bi-geo-alt-fill fs-5" style="color: var(--turf-primary-text, var(--turf-primary));"></i>
                                    <div>
                                        <div class="fw-semibold text-dark">Venue Address</div>
                                        <div class="text-muted">{{ $turf->address }}, {{ $turf->city }}, {{ $turf->state }} {{ $turf->pincode }}</div>
                                    </div>
                                </div>
                            </div>
                            @if ($contactPhone)
                                <div class="col-sm-6">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi bi-telephone-fill fs-5" style="color: var(--turf-primary-text, var(--turf-primary));"></i>
                                        <div>
                                            <div class="fw-semibold text-dark">Phone</div>
                                            <a href="tel:{{ preg_replace('/\s+/', '', $contactPhone) }}" class="text-muted text-decoration-none">{{ $contactPhone }}</a>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if ($contactEmail)
                                <div class="col-sm-6">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi bi-envelope-fill fs-5" style="color: var(--turf-primary-text, var(--turf-primary));"></i>
                                        <div>
                                            <div class="fw-semibold text-dark">Email</div>
                                            <a href="mailto:{{ $contactEmail }}" class="text-muted text-decoration-none">{{ $contactEmail }}</a>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="mt-auto pt-3 border-top">
                            <div class="small fw-semibold text-uppercase text-muted mb-2" style="letter-spacing: 0.06em;">Follow &amp; Connect</div>
                            @if ($socialLinks !== [])
                                @php
                                    $socialMeta = [
                                        'instagram' => ['label' => 'Instagram', 'icon' => 'bi-instagram'],
                                        'facebook' => ['label' => 'Facebook', 'icon' => 'bi-facebook'],
                                        'youtube' => ['label' => 'YouTube', 'icon' => 'bi-youtube'],
                                        'whatsapp' => ['label' => 'WhatsApp', 'icon' => 'bi-whatsapp'],
                                        'website' => ['label' => 'Website', 'icon' => 'bi-globe2'],
                                    ];
                                @endphp
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($socialLinks as $key => $url)
                                        @php
                                            $href = $key === 'whatsapp' && ! str_starts_with($url, 'http')
                                                ? 'https://wa.me/' . preg_replace('/\D+/', '', $url)
                                                : $url;
                                        @endphp
                                        <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" class="social-pill-link">
                                            <i class="bi {{ $socialMeta[$key]['icon'] ?? 'bi-link-45deg' }}"></i>
                                            <span>{{ $socialMeta[$key]['label'] ?? ucfirst($key) }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <p class="small text-muted mb-0">Social links can be added in the owner's Page Customization settings.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4 pt-3 border-top small text-muted">
                Powered by <a href="{{ route('register', ['account_type' => 'owner']) }}" class="fw-semibold text-decoration-none" style="color: var(--turf-primary-text, var(--turf-primary));">YourTurf</a> &bull; Launch your turf booking website free
            </div>
        </div>
    </section>
@endsection
