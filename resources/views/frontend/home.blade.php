@extends('layouts.frontend')

@section('title', setting('site_name', 'YourTurf') . ' — Turf Management SaaS & Instant Slot Booking')

@push('meta')
    <meta name="description" content="Launch your turf's branded website, manage 30-minute slot bookings, capture enquiries in a 5-stage Lead CRM, and collect verified Razorpay payments starting at ₹499/month.">
    <meta property="og:title" content="{{ setting('site_name', 'YourTurf') }} — Complete Turf Business & Booking Platform">
    <meta property="og:description" content="Affordable online identity and full operations workspace for turf owners, paired with instant 24-hour slot booking for players.">
@endpush

@push('styles')
    <link href="{{ asset('assets/css/homepage.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="yt-home">
    <!-- =========================================================
         1. EDITORIAL LIGHT HERO
         ========================================================= -->
    <section class="yt-landing-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="yt-kicker">YourTurf Online Platform</div>
                    <h1 class="yt-title-xl mb-4">
                        Launch your turf online and run every booking, lead, and payment in one calm workspace.
                    </h1>
                    <p class="yt-prose mb-4">
                        Get a branded venue landing page with custom colors and gallery, 30-minute slot scheduling, visitor enquiry capture, and Razorpay checkout without hiring an agency or maintaining custom code. Players discover courts and book slots in minutes.
                    </p>

                    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                        <a href="{{ route('register', ['account_type' => 'owner']) }}" class="btn btn-primary px-4 py-2">
                            Register Your Turf <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="{{ route('turfs.index') }}" class="btn btn-outline-dark px-4 py-2">
                            Explore Turfs
                        </a>
                        <a href="#pricing" class="small fw-semibold text-decoration-none text-dark ms-1">
                            View Pricing &rarr;
                        </a>
                    </div>

                    <!-- Integrated Venue Discovery Bar -->
                    <form action="{{ route('turfs.index') }}" method="GET" class="yt-search-bar" aria-label="Search approved turfs">
                        <div class="row g-2 align-items-center">
                            <div class="col-sm-5">
                                <label for="heroSearchQuery" class="visually-hidden">Turf name or area</label>
                                <input id="heroSearchQuery" type="text" name="q" class="form-control border-0 bg-transparent" placeholder="Search turf or area...">
                            </div>
                            <div class="col-sm-4">
                                <label for="heroSearchCity" class="visually-hidden">City</label>
                                <select id="heroSearchCity" name="city" class="form-select border-0 bg-transparent">
                                    <option value="all">All Cities</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city }}">{{ $city }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-3 d-grid">
                                <button type="submit" class="btn btn-primary btn-sm py-2">Find Ground</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-lg-6">
                    <div class="yt-hero-visual">
                        <div class="yt-hero-photo">
                            <img src="{{ asset('images/turf-hero-pitch.jpg') }}" alt="Floodlit multi-sport turf pitch managed on YourTurf">
                        </div>
                        <div class="yt-hero-caption-strip">
                            <div class="row g-3 small text-muted">
                                <div class="col-4">
                                    <div class="fw-semibold text-dark">Branded Microsite</div>
                                    <div>Own colors, banner &amp; gallery</div>
                                </div>
                                <div class="col-4 border-start">
                                    <div class="fw-semibold text-dark">24h Slot Engine</div>
                                    <div>30m–4h rules &amp; peak rates</div>
                                </div>
                                <div class="col-4 border-start">
                                    <div class="fw-semibold text-dark">Razorpay Ready</div>
                                    <div>Advance &amp; on-arrival deposits</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         2. THE AGENCY STRUGGLE VS. YOURTURF PEACE OF MIND
         ========================================================= -->
    <section class="yt-section">
        <div class="container">
            <div class="mb-5">
                <div class="yt-kicker">Affordable Online Identity</div>
                <h2 class="yt-title-lg mb-3">
                    Stop explaining turf rules to outside agencies — launch and control everything yourself.
                </h2>
                <p class="yt-prose-wide mw-100 mb-0">
                    Running a box cricket or football ground has real daily pressure: evening floodlight timings, peak vs off-peak pricing, counter walk-ins, and WhatsApp enquiries. Generic web agencies rarely understand sports slot math — and charge lakhs just to build a static site.
                </p>
            </div>

            <!-- Visual Emotional Comparison: Frustrated with Agencies vs Relaxed on YourTurf -->
            <div class="row g-4 mb-5">
                <div class="col-lg-6">
                    <div class="yt-story-frame yt-story-frame--stress h-100">
                        <div class="yt-story-media">
                            <img src="{{ asset('images/marketing-agency-frustrated.svg') }}" alt="Turf owner stressed with expensive agency retainers and manual registers">
                        </div>
                        <div class="yt-story-body">
                            <div class="small fw-semibold text-uppercase mb-2" style="color: #B91C1C; letter-spacing: 0.06em;">
                                Without YourTurf &bull; Custom Agency &amp; Registers
                            </div>
                            <h3 class="h4 fw-bold mb-3">Long delays, heavy invoices, and missed bookings.</h3>
                            <ul class="yt-story-list">
                                <li>
                                    <i class="bi bi-x-circle text-danger"></i>
                                    <span><strong>Repeatedly explaining turf rules:</strong> Web agencies struggle with 30-minute intervals, evening floodlight rates, weekend prices, and late-night hours.</span>
                                </li>
                                <li>
                                    <i class="bi bi-x-circle text-danger"></i>
                                    <span><strong>Lakhs spent before taking 1 booking:</strong> Paying ₹50,000–₹2,00,000+ upfront for custom development plus ongoing hosting and renewal charges.</span>
                                </li>
                                <li>
                                    <i class="bi bi-x-circle text-danger"></i>
                                    <span><strong>Waiting days on developers for simple changes:</strong> Calling an agency every time you need a new banner image, holiday notice, or seasonal price edit.</span>
                                </li>
                                <li>
                                    <i class="bi bi-x-circle text-danger"></i>
                                    <span><strong>Double bookings during rush hours:</strong> Phone calls, paper notebooks, and WhatsApp chats overlap—two squads turn up for the same 8 PM slot.</span>
                                </li>
                                <li>
                                    <i class="bi bi-x-circle text-danger"></i>
                                    <span><strong>Fake cash promises &amp; last-minute cancels:</strong> Unpaid bookings block prime evening slots while players fail to show up at kickoff.</span>
                                </li>
                                <li>
                                    <i class="bi bi-x-circle text-danger"></i>
                                    <span><strong>Lost tournament calls &amp; messy cash registers:</strong> Corporate enquiries disappear in personal chats while advances and reception cash sit unorganized.</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="yt-story-frame yt-story-frame--calm h-100">
                        <div class="yt-story-media">
                            <img src="{{ asset('images/marketing-owner-relaxed.jpg') }}" alt="Relaxed Indian turf owner managing bookings calmly on a tablet in daylight">
                        </div>
                        <div class="yt-story-body">
                            <div class="small fw-semibold text-uppercase mb-2" style="color: #0F7B56; letter-spacing: 0.06em;">
                                With YourTurf &bull; Ready From ₹499/Month
                            </div>
                            <h3 class="h4 fw-bold mb-3">Full control of your website, calendar, and cash flow.</h3>
                            <ul class="yt-story-list">
                                <li>
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span><strong>Built for 30-min &amp; late-night match slots:</strong> Set your own slot timings, evening floodlight rates, weekend pricing, and post-midnight schedules from day one.</span>
                                </li>
                                <li>
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span><strong>Launch from ₹499/month instead of lakhs:</strong> Go live with your own turf page, booking calendar, and owner workspace—upgrade only when your venue grows.</span>
                                </li>
                                <li>
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span><strong>Edit brand colors, photos &amp; rules anytime:</strong> Update your logo, banner, gallery photos, map, social links, and closed dates yourself in seconds.</span>
                                </li>
                                <li>
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span><strong>Walk-ins &amp; online slots stay synced cleanly:</strong> Log phone/desk bookings alongside online reservations so two teams are never booked together.</span>
                                </li>
                                <li>
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span><strong>Stop fake holds with a 10% on-arrival deposit:</strong> Require a token deposit upfront online via Razorpay even when Pay at Turf is allowed.</span>
                                </li>
                                <li>
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span><strong>All enquiries, cash ledgers &amp; staff in one view:</strong> Save every visitor enquiry, track lead follow-ups, mark staff attendance, and download revenue reports.</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Concise Cost & Ownership Table -->
            <div class="table-responsive yt-compare-table">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th style="width: 28%;">Comparison Area</th>
                            <th style="width: 36%;">Traditional Custom Website</th>
                            <th style="width: 36%; color: #0F7B56;">YourTurf Platform</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-semibold text-dark">Cost to Go Online</td>
                            <td class="text-muted">₹50,000 – ₹2,00,000+ agency setup + hosting renewals</td>
                            <td class="fw-semibold text-dark">Starts at ₹499/month (₹4,990/year)</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold text-dark">Booking &amp; Double-Booking Safety</td>
                            <td class="text-muted">Manual WhatsApp checks or enquiry-only contact forms</td>
                            <td class="text-dark">Live 24-hour slot calendar that stops double bookings</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold text-dark">Razorpay &amp; Deposits</td>
                            <td class="text-muted">Extra developer charges for payment setup &amp; fixes</td>
                            <td class="text-dark">Ready Razorpay checkout + mandatory on-arrival deposit %</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    @include('frontend.partials.home.why-yourturf')

    <!-- =========================================================
         3. HOW IT WORKS FOR OWNERS & PLAYERS (BOOKING WALKTHROUGH)
         ========================================================= -->
    <section class="yt-section">
        <div class="container">
            <!-- Story Row 1: Why YourTurf is Best for Turf Owners -->
            <div class="row align-items-center g-5 pb-5 mb-5 border-bottom">
                <div class="col-lg-6">
                    <div class="yt-story-frame">
                        <div class="yt-story-media">
                            <img src="{{ asset('images/turf-cricket-arena.jpg') }}" alt="Artificial grass cricket and football arena ready for bookings">
                        </div>
                        <div class="p-3 bg-white small text-muted d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-building-check text-success me-1"></i>Built for Cricket Cages, 5v5/7v7 Football &amp; Multi-Sport Turfs</span>
                            <span class="fw-semibold text-dark">All-in-One Suite</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="yt-kicker">Why YourTurf Is Best for Turf Owners</div>
                    <h2 class="yt-title-lg mb-3">
                        Designed for how Indian turf businesses earn, schedule, and grow every day.
                    </h2>
                    <p class="yt-prose mb-4">
                        Whether you run one rooftop cricket cage or multiple floodlit arenas across cities, YourTurf organizes your public branding, desk bookings, staff attendance, and collections under a single roof.
                    </p>
                    <div class="yt-flow-row" style="grid-template-columns: repeat(2, 1fr); gap: 1.5rem; padding-top: 0;">
                        <div class="yt-flow-step">
                            <div class="yt-flow-num">01 / IDENTITY</div>
                            <h4>Own Custom Venue Page</h4>
                            <p class="yt-prose small mb-0">Showcase logo, colors, banner, services, LightGallery portfolio, map, and socials cleanly.</p>
                        </div>
                        <div class="yt-flow-step">
                            <div class="yt-flow-num">02 / REVENUE CONTROL</div>
                            <h4>Walk-in &amp; Online Sync</h4>
                            <p class="yt-prose small mb-0">Record reception Cash/UPI alongside online Razorpay advances without calendar clashes.</p>
                        </div>
                        <div class="yt-flow-step">
                            <div class="yt-flow-num">03 / ENQUIRIES</div>
                            <h4>Capture Bulk &amp; League Leads</h4>
                            <p class="yt-prose small mb-0">Save contact messages, assign follow-up stages in Lead CRM, and convert enquiries to bookings.</p>
                        </div>
                        <div class="yt-flow-step">
                            <div class="yt-flow-num">04 / TEAM &amp; RULES</div>
                            <h4>Staff, Coupons &amp; Cutoffs</h4>
                            <p class="yt-prose small mb-0">Track ground staff shifts, publish promo codes, and enforce pre-match cancellation windows.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Story Row 2: Booking Explained Simply for Customers -->
            <div class="row align-items-center g-5">
                <div class="col-lg-6 order-lg-1 order-2">
                    <div class="yt-kicker">For Players &amp; Customers (Free ₹0)</div>
                    <h2 class="yt-title-lg mb-3">
                        How turf booking works — clear timings, honest prices, and zero phone tag.
                    </h2>
                    <p class="yt-prose mb-4">
                        Players do not have to call five numbers to ask if an evening court is free. Everything happens openly in four clear steps with a free lifetime player account.
                    </p>
                    <ul class="yt-story-list mb-4">
                        <li>
                            <i class="bi bi-1-circle-fill text-success"></i>
                            <span><strong>Browse &amp; Compare Openly:</strong> Filter verified grounds by city, sport, or 24&times;7 access and inspect pitch photos, amenities, and player reviews first.</span>
                        </li>
                        <li>
                            <i class="bi bi-2-circle-fill text-success"></i>
                            <span><strong>Pick Continuous Time Slots:</strong> Select 1 hour, 2 hours, or custom intervals across the 24-hour clock — base, floodlight peak, and weekend rates show before checkout.</span>
                        </li>
                        <li>
                            <i class="bi bi-3-circle-fill text-success"></i>
                            <span><strong>10-Minute Slot Hold &amp; Coupons:</strong> Selected timings stay reserved while adding optional turf equipment add-ons or promo coupon codes.</span>
                        </li>
                        <li>
                            <i class="bi bi-4-circle-fill text-success"></i>
                            <span><strong>Flexible Payment &amp; Player Dashboard:</strong> Pay full online, partial advance, or the venue's on-arrival deposit via Razorpay — view receipts, cancel within cutoff, or raise support tickets free.</span>
                        </li>
                    </ul>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('turfs.index') }}" class="btn btn-primary px-4">Explore Turfs to Book</a>
                        @guest
                            <a href="{{ route('register', ['account_type' => 'customer']) }}" class="btn btn-outline-dark px-4">Create Free Player Account</a>
                        @endguest
                    </div>
                </div>

                <div class="col-lg-6 order-lg-2 order-1">
                    <div class="yt-story-frame">
                        <div class="yt-story-media">
                            <img src="{{ asset('images/marketing-players-booking.svg') }}" alt="Players on a sunny turf pitch confirming their match time slot on a smartphone">
                        </div>
                        <div class="p-3 bg-white small text-muted d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-check2-circle text-success me-1"></i>Transparent 30-Min Slots &bull; Verified Turf Receipts</span>
                            <span class="fw-semibold text-success">Customer Signup Free (₹0)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         4. CORE CAPABILITIES — ASYMMETRIC SPOTLIGHTS
         ========================================================= -->
    <section id="features" class="yt-section border-top">
        <div class="container">
            <!-- Spotlight A: Booking Availability & Anti-Hoarding Deposit Engine -->
            <div class="row align-items-center g-5 pb-5 mb-5 border-bottom">
                <div class="col-lg-6">
                    @include('frontend.partials.home.slot-engine-preview')
                </div>
                <div class="col-lg-6">
                    <div class="yt-kicker">Booking &amp; Availability Engine</div>
                    <h2 class="yt-title-lg mb-3">
                        Real-time slot availability that stops double bookings and zero-rupee slot hoarding.
                    </h2>
                    <p class="yt-prose mb-4">
                        Configure slot intervals from 30 minutes to 4 hours, run normal or overnight post-midnight hours, apply priority time-range pricing rules, and block maintenance slots in seconds from your Owner calendar.
                    </p>
                    <ul class="yt-checklist">
                        <li><i class="bi bi-check2-circle"></i><span>Automatic slot locks and a temporary 10-minute checkout hold stop two teams from paying for the same hour.</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Quick walk-in booking lets your reception staff keep online availability updated whenever players call in.</span></li>
                        <li><i class="bi bi-check2-circle"></i><span><strong>On-Arrival Minimum Deposit %:</strong> require a token (e.g. 10%) upfront via Razorpay even on Pay-at-Turf bookings.</span></li>
                    </ul>
                </div>
            </div>

            <!-- Spotlight B: Lead Management & Contact Form Capture -->
            <div class="row align-items-center g-5 pb-5 mb-5 border-bottom">
                <div class="col-lg-5">
                    <div class="yt-kicker">Leads &amp; Enquiry Capture</div>
                    <h2 class="yt-title-lg mb-3">
                        Capture every tournament, academy, and corporate enquiry before it slips away.
                    </h2>
                    <p class="yt-prose mb-4">
                        Every turf microsite includes a dedicated contact section paired with your map location and social profiles. Visitor enquiries save directly inside your Owner panel so phone calls and bulk requests never get buried.
                    </p>
                    <ul class="yt-checklist mb-4">
                        <li><i class="bi bi-check2-circle"></i><span><strong>Contact Form Submissions:</strong> stored centrally under each turf's Enquiries log on all active plans.</span></li>
                        <li><i class="bi bi-check2-circle"></i><span><strong>Custom Booking Form Builder (Growth+):</strong> add dropdowns, team counts, and equipment questions per venue.</span></li>
                        <li><i class="bi bi-check2-circle"></i><span><strong>5-Stage Lead CRM (Pro Scale):</strong> microsite enquiries auto-enter your pipeline with notes, estimated ₹ values, follow-up dates, and booking conversion stages.</span></li>
                    </ul>
                </div>
                <div class="col-lg-7">
                    @include('frontend.partials.home.crm-inbox-preview')
                </div>
            </div>

            <!-- Spotlight C: Razorpay Payments & Financial Ledger -->
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    @include('frontend.partials.home.razorpay-checkout-preview')
                </div>
                <div class="col-lg-6">
                    <div class="yt-kicker">Razorpay Integration &amp; Ledger</div>
                    <h2 class="yt-title-lg mb-3">
                        Verified Razorpay checkout out of the box — zero payment code to write.
                    </h2>
                    <p class="yt-prose mb-4">
                        YourTurf connects directly to <strong>Razorpay</strong> out of the box, so you can start accepting UPI, Cards, and NetBanking from day one with no gateway coding or manual payment verification headaches.
                    </p>
                    <ul class="yt-checklist">
                        <li><i class="bi bi-check2-circle"></i><span>Every online payment and subscription charge is verified automatically with Razorpay before slots confirm—blocking fake screenshots.</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Choose per turf whether to accept Online payment, Pay on Arrival, custom Advance %, and On-Arrival Minimum Deposit %.</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>See collected vs balance due on each booking, record Cash/UPI received at reception, apply coupons, and download clean revenue reports.</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         5. COMPLETE OPERATIONS SUITE (SPACIOUS HAIRLINE GRID)
         ========================================================= -->
    <section class="yt-section yt-section--stone">
        <div class="container">
            <div class="mb-5">
                <div class="yt-kicker">Everything Else Included</div>
                <h2 class="yt-title-lg mb-2">Modular tools built for daily turf operations.</h2>
                <p class="yt-prose-wide mb-0">
                    Every feature stays organized inside your own private owner workspace based on your active plan.
                </p>
            </div>

            <div class="yt-module-grid">
                <div class="yt-module-item">
                    <h4>Services &amp; Session Packages</h4>
                    <p>List fixed packages like Box Cricket Hours, Football Matches, or Coaching Drills directly on your venue page under Growth and Pro plans.</p>
                </div>
                <div class="yt-module-item">
                    <h4>Staff Accounts &amp; Daily Attendance</h4>
                    <p>Add ground supervisors and evening desk managers, set shift timings and working days, and mark daily attendance cleanly.</p>
                </div>
                <div class="yt-module-item">
                    <h4>Email &amp; WhatsApp Customer Alerts</h4>
                    <p>Connect your business email for automatic booking notifications on every owner plan, plus WhatsApp customer updates on the Pro plan.</p>
                </div>
                <div class="yt-module-item">
                    <h4>Venue Approvals &amp; Account Oversight</h4>
                    <p>Platform moderators review new turf listings for player trust while managing plan subscriptions, payment receipts, and account security.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         6. LIVE APPROVED VENUES ON YOURTURF
         ========================================================= -->
    <section class="yt-section">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end mb-5 gap-3">
                <div>
                    <div class="yt-kicker">Live Directory</div>
                    <h2 class="yt-title-lg mb-2">Explore Approved Turfs</h2>
                    <p class="yt-prose mb-0">
                        Open any listed venue to inspect its owner-customized landing page and live 30-minute booking schedule.
                    </p>
                </div>
                <a href="{{ route('turfs.index') }}" class="btn btn-outline-dark">
                    View All Turfs <i class="bi bi-arrow-right ms-1"></i>
                </a>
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
                                    {{ $turf->open_247 ? 'Open 24h' : 'Daily Schedule' }}
                                </span>
                            </div>
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <h4 class="fw-semibold mb-0">
                                        <a href="{{ route('turfs.show', $turf) }}" class="text-dark">{{ $turf->name }}</a>
                                    </h4>
                                    <span class="small fw-semibold text-nowrap">
                                        <i class="bi bi-star-fill star-rating me-1"></i>{{ $avgRating }}
                                    </span>
                                </div>
                                <p class="small text-muted mb-3">{{ $turf->address ?: $turf->city }} &bull; {{ $turf->city }}</p>
                                <div class="d-flex flex-wrap gap-1 mb-4">
                                    @foreach (array_slice($turf->sports ?? [], 0, 3) as $sport)
                                        <span class="sport-badge">{{ $sport }}</span>
                                    @endforeach
                                </div>
                                <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center gap-2">
                                    <div class="turf-price">₹{{ number_format((float) $turf->base_rate_30min, 0) }} <small>/ 30 min</small></div>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('turfs.book', $turf) }}" class="btn btn-primary btn-sm">Book</a>
                                        <a href="{{ route('turfs.show', $turf) }}" class="btn btn-outline-primary btn-sm">Microsite</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card p-5 text-center">
                            <p class="text-muted mb-3">Approved sports venues will appear here once published by venue owners.</p>
                            <div><a href="{{ route('register', ['account_type' => 'owner']) }}" class="btn btn-primary btn-sm">Register a Turf Venue</a></div>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- =========================================================
         7. LIVE SUBSCRIPTION PLANS & MODULAR PRICING
         ========================================================= -->
    <section id="pricing" class="yt-section yt-section--stone">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-4 mb-5">
                <div>
                    <div class="yt-kicker">Transparent SaaS Pricing</div>
                    <h2 class="yt-title-lg mb-2">Pay only for the modules your turf needs.</h2>
                    <p class="yt-prose mb-0">
                        Built around predictable modular pricing: Base Owner Platform (₹{{ number_format((float) setting('owner_registration_fee', 499), 0) }}) + Services Module (+₹{{ number_format((float) setting('services_module_price', 500), 0) }}) + Analytics &amp; Leads CRM (+₹{{ number_format((float) setting('analytics_leads_module_price', 1000), 0) }}). Player accounts are always <strong>Free (₹0)</strong>.
                    </p>
                </div>

                <div class="yt-audience-tabs" role="group" aria-label="Billing Cycle Toggle">
                    <button type="button" class="yt-audience-tab is-active" data-billing-toggle="monthly">Monthly</button>
                    <button type="button" class="yt-audience-tab" data-billing-toggle="yearly">Yearly</button>
                </div>
            </div>

            <div class="row g-4 mb-5">
                @forelse ($plans as $plan)
                    <div class="col-lg-4">
                        <div class="yt-plan-card {{ $plan->is_popular ? 'yt-plan-card--popular' : '' }}">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="fw-semibold mb-0">{{ $plan->name }}</h4>
                                @if ($plan->is_popular)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Most Popular</span>
                                @endif
                            </div>

                            <p class="small text-muted mb-4" style="min-height: 44px;">{{ $plan->description }}</p>

                            <div class="mb-4 pb-4 border-bottom">
                                <div class="d-flex align-items-baseline gap-1">
                                    <span class="yt-plan-price"
                                          data-price-monthly="₹{{ number_format((float) $plan->monthly_price, 0) }}"
                                          data-price-yearly="₹{{ number_format((float) $plan->yearly_price, 0) }}">
                                        ₹{{ number_format((float) $plan->monthly_price, 0) }}
                                    </span>
                                    <span class="small text-muted" data-billing-suffix>/ month</span>
                                </div>
                                <div class="small text-muted mt-2">
                                    {{ $plan->trial_days > 0 ? $plan->trial_days . '-day trial' : 'Instant activation via Razorpay' }} &bull; Yearly: ₹{{ number_format((float) $plan->yearly_price, 0) }}
                                </div>
                            </div>

                            <ul class="yt-checklist mb-4 flex-grow-1">
                                @foreach (($plan->highlights ?? []) as $item)
                                    <li><i class="bi bi-check2"></i><span>{{ $item }}</span></li>
                                @endforeach
                                <li><i class="bi bi-layers"></i><span>Quotas: {{ $plan->formatLimit($plan->max_turfs) }} Turf(s), {{ $plan->formatLimit($plan->max_grounds) }} Ground(s), {{ $plan->formatLimit($plan->max_staff) }} Staff</span></li>
                            </ul>

                            <a href="{{ route('register', ['account_type' => 'owner', 'plan_id' => $plan->id]) }}"
                               data-plan-cta
                               data-base-href="{{ route('register', ['account_type' => 'owner', 'plan_id' => $plan->id]) }}"
                               class="btn {{ $plan->is_popular ? 'btn-primary' : 'btn-outline-dark' }} w-100 py-2">
                                Choose {{ $plan->name }}
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card p-4 text-center text-muted">Subscription plans are configurable inside the Admin Panel.</div>
                    </div>
                @endforelse
            </div>

            <!-- Plan Quota & Feature Comparison Table -->
            @if ($plans->isNotEmpty())
                <div class="table-responsive yt-compare-table">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Plan Comparison</th>
                                @foreach ($plans as $plan)
                                    <th class="text-center">{{ $plan->name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold">Registered Turfs Limit</td>
                                @foreach ($plans as $plan)
                                    <td class="text-center">{{ $plan->formatLimit($plan->max_turfs) }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="fw-semibold">Grounds / Pitches Limit</td>
                                @foreach ($plans as $plan)
                                    <td class="text-center">{{ $plan->formatLimit($plan->max_grounds) }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="fw-semibold">Staff Accounts Limit</td>
                                @foreach ($plans as $plan)
                                    <td class="text-center">{{ $plan->formatLimit($plan->max_staff) }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="fw-semibold">Services &amp; Form Builder &amp; Coupons</td>
                                @foreach ($plans as $plan)
                                    <td class="text-center">
                                        @if ($plan->services_enabled)
                                            <span class="text-success fw-semibold">Included ({{ $plan->formatLimit($plan->max_services) }})</span>
                                        @else
                                            <span class="text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="fw-semibold">5-Stage Lead Tracker &amp; Revenue Reports</td>
                                @foreach ($plans as $plan)
                                    <td class="text-center">
                                        @if ($plan->leads_enabled && $plan->analytics_enabled)
                                            <span class="text-success fw-semibold">Included</span>
                                        @else
                                            <span class="text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="fw-semibold">WhatsApp Booking Updates</td>
                                @foreach ($plans as $plan)
                                    <td class="text-center">
                                        @if ($plan->whatsapp_enabled)
                                            <span class="text-success fw-semibold">Included</span>
                                        @else
                                            <span class="text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="fw-semibold">Venue Page, Contact Inbox &amp; Email Alerts</td>
                                @foreach ($plans as $plan)
                                    <td class="text-center"><span class="text-success fw-semibold">Included</span></td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <!-- =========================================================
         8. FAQ & PLATFORM CLARITY
         ========================================================= -->
    <section class="yt-section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-5">
                    <div class="yt-kicker">Common Questions</div>
                    <h2 class="yt-title-lg mb-3">Straight answers before you register.</h2>
                    <p class="yt-prose mb-4">
                        Everything from onboarding speed to how Razorpay verification and cash-on-arrival deposits behave in daily turf operations.
                    </p>
                    <div class="bg-light border rounded-4 p-4 small">
                        <div class="fw-semibold text-dark mb-2">Platform Support</div>
                        <div class="text-muted mb-1"><i class="bi bi-envelope me-2 text-success"></i>{{ setting('contact_email', 'support@saimantech.in') }}</div>
                        <div class="text-muted mb-1"><i class="bi bi-telephone me-2 text-success"></i>{{ setting('contact_phone', '+91 98250 00112') }}</div>
                        <div class="text-muted"><i class="bi bi-geo-alt me-2 text-success"></i>{{ setting('office_address', 'Prahlad Nagar, Ahmedabad, Gujarat') }}</div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="accordion" id="homeFaqAccordion">
                        <div class="accordion-item yt-faq-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    How do players register vs turf owners?
                                </button>
                            </h3>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#homeFaqAccordion">
                                <div class="accordion-body">
                                    Players register completely free (₹0) with email OTP verification and can immediately book slots, bookmark turfs, post reviews, and manage reservations. Turf owners choose a SaaS plan during signup, verify their email OTP, complete activation via Razorpay, and launch their first turf through the 6-step setup wizard.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item yt-faq-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    How does Razorpay work — do I need developer code?
                                </button>
                            </h3>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#homeFaqAccordion">
                                <div class="accordion-body">
                                    No technical coding is required. YourTurf includes a ready Razorpay checkout that automatically verifies every payment before slots confirm. As an owner, you simply toggle online or pay-on-arrival options and set your Advance % and On-Arrival Minimum Deposit % per turf.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item yt-faq-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    Can I stop fake cash-on-arrival slot bookings?
                                </button>
                            </h3>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#homeFaqAccordion">
                                <div class="accordion-body">
                                    Yes. Each turf has an editable <strong>On-Arrival Min Deposit (%)</strong> rule (for example 10%). When enabled, players selecting Pay at Turf must pay that minimum token deposit via Razorpay upfront before the booking finalizes and locks the slots; the balance remains payable on arrival.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item yt-faq-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                    Can I upgrade from Starter Base (₹499) later?
                                </button>
                            </h3>
                            <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#homeFaqAccordion">
                                <div class="accordion-body">
                                    Yes. Start on Starter Base (₹499/month) and upgrade anytime inside your Subscription screen to Growth Services (₹999/month) for Services, Coupons, and Custom Forms, or Pro Scale (₹1,999/month) for Lead Tracking, Revenue Reports, WhatsApp customer alerts, and unlimited venues — with optional Razorpay auto-renewal.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         9. FINAL CONVERSION BAND
         ========================================================= -->
    <section class="yt-section pt-0">
        <div class="container">
            <div class="yt-cta-band">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <div class="yt-kicker">Ready to Start</div>
                        <h2 class="yt-title-lg mb-2">Launch your branded turf page or book a match slot today.</h2>
                        <p class="yt-prose mb-0">
                            Start with Starter Base (₹499/month) as a turf operator, or create a free customer account to reserve courts across verified venues.
                        </p>
                    </div>
                    <div class="col-lg-5 d-flex flex-wrap justify-content-lg-end gap-2">
                        <a href="{{ route('register', ['account_type' => 'owner']) }}" class="btn btn-primary px-4 py-2">
                            Register Your Turf
                        </a>
                        <a href="{{ route('turfs.index') }}" class="btn btn-outline-dark px-4 py-2">
                            Explore Turfs
                        </a>
                        @guest
                            <a href="{{ route('login') }}" class="btn btn-outline-secondary px-3 py-2">
                                Login
                            </a>
                        @endguest
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Interactive 30-min Slot & 10% Deposit Demo Preview
        const demoWrap = document.getElementById('homeDemoSlots');
        const summaryEl = document.getElementById('homeDemoSummary');
        const depositEl = document.getElementById('homeDemoDeposit');
        const totalEl = document.getElementById('homeDemoTotal');
        const recalcDemo = () => {
            if (!demoWrap) return;
            const selected = Array.from(demoWrap.querySelectorAll('.yt-demo-slot.is-selected'));
            const count = selected.length;
            const subtotal = selected.reduce((sum, el) => sum + Number(el.getAttribute('data-rate') || 0), 0);
            const deposit = Math.round(subtotal * 0.10);
            if (summaryEl) summaryEl.textContent = count > 0 ? `${count} slot${count > 1 ? 's' : ''} (${count * 30} mins)` : 'No slots selected';
            if (depositEl) depositEl.textContent = `₹${deposit.toLocaleString('en-IN')} online token`;
            if (totalEl) totalEl.textContent = `₹${subtotal.toLocaleString('en-IN')}`;
        };
        if (demoWrap) {
            demoWrap.querySelectorAll('.yt-demo-slot:not(:disabled)').forEach((btn) => {
                btn.addEventListener('click', () => {
                    btn.classList.toggle('is-selected');
                    recalcDemo();
                });
            });
            recalcDemo();
        }

        // Billing Cycle Toggle (Monthly vs Yearly)
        const cycleBtns = document.querySelectorAll('[data-billing-toggle]');
        const priceEls = document.querySelectorAll('[data-price-monthly]');
        const suffixEls = document.querySelectorAll('[data-billing-suffix]');
        const planCtas = document.querySelectorAll('[data-plan-cta]');

        cycleBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const cycle = btn.getAttribute('data-billing-toggle') || 'monthly';
                cycleBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
                priceEls.forEach((el) => {
                    el.textContent = el.getAttribute(cycle === 'yearly' ? 'data-price-yearly' : 'data-price-monthly') || el.textContent;
                });
                suffixEls.forEach((el) => {
                    el.textContent = cycle === 'yearly' ? '/ year' : '/ month';
                });
                planCtas.forEach((cta) => {
                    const base = cta.getAttribute('data-base-href');
                    if (base) cta.setAttribute('href', `${base}&billing_cycle=${cycle}`);
                });
            });
        });
    });
</script>
@endpush
