@extends('layouts.frontend')

@section('title', setting('site_name', 'YourTurf') . ' — Free Turf Booking Website & Slot Management')

@php
    $commissionPercentVal = (float) ($commissionPercent ?? setting('platform_commission_percent', 4));
    $commissionLabel = rtrim(rtrim(number_format($commissionPercentVal, 2, '.', ''), '0'), '.');
    $convPercentVal = (float) ($conveniencePercent ?? setting('convenience_fee_percent', 2.5));
    $convLabel = rtrim(rtrim(number_format($convPercentVal, 2, '.', ''), '0'), '.');
    $minConvVal = (float) ($minConvenienceFee ?? setting('min_convenience_fee', 25));
    $minConvLabel = number_format($minConvVal, 0);
    $minArrivalVal = (int) ($minOnArrivalPercent ?? setting('min_on_arrival_percent', 20));
    $ownerSignupFeeVal = (float) ($ownerSignupVerificationFee ?? setting('owner_signup_verification_fee', 49));
    $ownerSignupFeeLabel = number_format($ownerSignupFeeVal, 0);
    $exampleBookingTotal = 2000;
    $exampleCommission = round($exampleBookingTotal * ($commissionPercentVal / 100), 0);
    $exampleOwnerNet = $exampleBookingTotal - $exampleCommission;
@endphp

@push('meta')
    <meta name="description" content="Launch your turf's branded booking website for ₹0/month ({{ $ownerSignupFeeVal > 0 ? '₹' . $ownerSignupFeeLabel . ' one-time verification' : 'free signup' }}) — just {{ $commissionLabel }}% commission per online booking with every turf tool included. No gateway setup: earnings land in your wallet.">
    <meta property="og:title" content="{{ setting('site_name', 'YourTurf') }} — Turf Booking Website for Owners">
    <meta property="og:description" content="Branded venue page, 24-hour slot booking and online checkout for ₹0/month. Single {{ $commissionLabel }}% online booking commission; owners get paid to their bank.">
@endpush

@push('styles')
    <link href="{{ asset('assets/css/homepage.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="yt-home">
    <!-- =========================================================
         1. STADIUM HERO BANNER (floodlit pitch, sporty)
         ========================================================= -->
    @php
        $heroSports = [
            ['name' => 'Box Cricket', 'icon' => 'bi-trophy'],
            ['name' => 'Football 5v5', 'icon' => 'bi-dribbble'],
            ['name' => 'Football 7v7', 'icon' => 'bi-dribbble'],
            ['name' => 'Badminton', 'icon' => 'bi-feather'],
            ['name' => 'Tennis', 'icon' => 'bi-circle-half'],
        ];
    @endphp
    <section class="yt-arena" aria-labelledby="heroTitle">
        <div class="yt-arena__media" aria-hidden="true">
            <img src="{{ asset('images/turf-hero-pitch.jpg') }}" alt="" width="1376" height="768" fetchpriority="high" decoding="async">
        </div>
        <div class="yt-arena__shade" aria-hidden="true"></div>
        <svg class="yt-arena__lines" viewBox="0 0 600 600" fill="none" aria-hidden="true" focusable="false">
            <circle cx="300" cy="300" r="150" stroke="currentColor" stroke-width="2"/>
            <circle cx="300" cy="300" r="6" fill="currentColor"/>
            <line x1="300" y1="0" x2="300" y2="600" stroke="currentColor" stroke-width="2"/>
            <rect x="470" y="170" width="160" height="260" stroke="currentColor" stroke-width="2"/>
        </svg>
        <span class="yt-arena__flare" aria-hidden="true"></span>

        <div class="container position-relative">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <div class="yt-arena__badge">
                        <span class="yt-arena__live" aria-hidden="true"></span>
                        ₹0/month turf booking website &bull; {{ $ownerSignupFeeVal > 0 ? '₹' . $ownerSignupFeeLabel . ' one-time verification' : 'Free owner signup' }}
                    </div>

                    <h1 id="heroTitle" class="yt-arena__title">
                        Fill every slot.
                        <span class="yt-arena__title-hl">Get paid online.</span>
                    </h1>

                    <p class="yt-arena__lead">
                        Launch a branded booking website for your turf in minutes — 24&#8209;hour slot booking, online checkout, lead CRM, and a payout wallet{{ $ownerSignupFeeVal > 0 ? ', starting with a one-time ₹' . $ownerSignupFeeLabel . ' owner verification' : ', free to join' }}.
                        Zero monthly plans: pay a single {{ $commissionLabel }}% commission only on online bookings.
                    </p>

                    <div class="d-flex flex-wrap align-items-center gap-3 mb-5">
                        <a href="{{ route('register', ['account_type' => 'owner']) }}" class="btn yt-btn-lime">
                            {{ $ownerSignupFeeVal > 0 ? 'Register Your Turf — ₹' . $ownerSignupFeeLabel : 'List Your Turf Free' }} <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="{{ route('turfs.index') }}" class="btn yt-btn-ghost">
                            <i class="bi bi-geo-alt me-1"></i> Explore Turfs
                        </a>
                        <a href="#pricing" class="yt-arena__link">View pricing <i class="bi bi-chevron-right"></i></a>
                    </div>

                    <dl class="yt-arena__stats">
                        <div>
                            <dt>₹0</dt>
                            <dd>Monthly fee to start</dd>
                        </div>
                        <div>
                            <dt>24/7</dt>
                            <dd>Online slot booking</dd>
                        </div>
                        <div>
                            <dt>₹500</dt>
                            <dd>Min. bank withdrawal</dd>
                        </div>
                    </dl>
                </div>

                <!-- Scoreboard-style product preview -->
                <div class="col-lg-5 d-none d-lg-block">
                    <div class="yt-scoreboard" aria-label="Example of the owner booking board">
                        <div class="yt-scoreboard__head">
                            <span><span class="yt-arena__live" aria-hidden="true"></span> Tonight&rsquo;s slots</span>
                            <span class="yt-scoreboard__venue">Turf A &middot; Floodlit</span>
                        </div>
                        <ul class="yt-scoreboard__rows">
                            <li>
                                <span class="yt-scoreboard__time">7:00<small>PM</small></span>
                                <span class="yt-scoreboard__what"><strong>Box Cricket</strong><small>Paid online &middot; ₹1,200</small></span>
                                <span class="yt-chip yt-chip--booked">Booked</span>
                            </li>
                            <li>
                                <span class="yt-scoreboard__time">8:00<small>PM</small></span>
                                <span class="yt-scoreboard__what"><strong>Football 5v5</strong><small>20% deposit secured</small></span>
                                <span class="yt-chip yt-chip--booked">Booked</span>
                            </li>
                            <li>
                                <span class="yt-scoreboard__time">9:00<small>PM</small></span>
                                <span class="yt-scoreboard__what"><strong>Football 7v7</strong><small>Peak rate &middot; ₹1,600</small></span>
                                <span class="yt-chip yt-chip--open">Open</span>
                            </li>
                        </ul>
                        <div class="yt-scoreboard__wallet">
                            <span class="yt-scoreboard__wallet-icon"><i class="bi bi-wallet2"></i></span>
                            <span>
                                <small>Wallet credit</small>
                                <strong>+ ₹1,152</strong>
                            </span>
                            <span class="yt-scoreboard__wallet-note">Withdraw to bank</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Player search -->
            <form action="{{ route('turfs.index') }}" method="GET" class="yt-arena__search" aria-label="Search approved turfs">
                <div class="yt-arena__search-label"><i class="bi bi-search"></i> Looking to play? Find a ground near you</div>
                <div class="yt-arena__search-fields">
                    <div class="yt-arena__field">
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <label for="heroSearchQuery" class="visually-hidden">Turf name or area</label>
                        <input id="heroSearchQuery" type="text" name="q" class="form-control" placeholder="Turf name or area">
                    </div>
                    <div class="yt-arena__field">
                        <i class="bi bi-buildings" aria-hidden="true"></i>
                        <label for="heroSearchCity" class="visually-hidden">City</label>
                        <select id="heroSearchCity" name="city" class="form-select">
                            <option value="all">All cities</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city }}">{{ $city }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="yt-arena__field">
                        <i class="bi bi-trophy" aria-hidden="true"></i>
                        <label for="heroSearchSport" class="visually-hidden">Sport</label>
                        <select id="heroSearchSport" name="sport" class="form-select">
                            <option value="all">All sports</option>
                            @foreach ($heroSports as $sport)
                                <option value="{{ $sport['name'] }}">{{ $sport['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn yt-arena__search-btn">Find Ground</button>
                </div>
            </form>
        </div>

        <!-- Sport ticker -->
        <div class="yt-ticker">
            <div class="yt-ticker__track">
                @foreach ([0, 1] as $loopCopy)
                    <ul class="yt-ticker__list" @if ($loopCopy) aria-hidden="true" @endif>
                        @foreach ($heroSports as $sport)
                            <li>
                                <a href="{{ route('turfs.index', ['sport' => $sport['name']]) }}" @if ($loopCopy) tabindex="-1" @endif>
                                    <i class="bi {{ $sport['icon'] }}" aria-hidden="true"></i>{{ $sport['name'] }}
                                </a>
                            </li>
                            <li class="yt-ticker__sep" aria-hidden="true">✦</li>
                        @endforeach
                        <li><span>Instant slot confirmation</span></li>
                        <li class="yt-ticker__sep" aria-hidden="true">✦</li>
                        <li><span>Pay online &middot; Play tonight</span></li>
                        <li class="yt-ticker__sep" aria-hidden="true">✦</li>
                    </ul>
                @endforeach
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
                    Running a box cricket or football ground has real daily pressure: evening floodlight timings, peak vs off-peak pricing, counter walk-ins, and bulk phone enquiries. Generic web agencies rarely understand sports slot math — and charge lakhs just to build a static site.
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
                                    <span><strong>Double bookings during rush hours:</strong> Phone calls, paper notebooks, and manual messages overlap—two squads turn up for the same 8 PM slot.</span>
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
                                With YourTurf &bull; ₹0/Month &bull; No Subscriptions
                            </div>
                            <h3 class="h4 fw-bold mb-3">Full control of your website, calendar, and cash flow.</h3>
                            <ul class="yt-story-list">
                                <li>
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span><strong>Built for 30-min &amp; late-night match slots:</strong> Set your own slot timings, evening floodlight rates, weekend pricing, and post-midnight schedules from day one.</span>
                                </li>
                                <li>
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span><strong>Avoid spending lakhs on agencies:</strong> Go live with your own turf page, booking calendar, CRM, and owner workspace for {{ $ownerSignupFeeVal > 0 ? 'a one-time ₹' . $ownerSignupFeeLabel . ' verification and' : '' }} ₹0/month — just a single {{ $commissionLabel }}% commission on online bookings.</span>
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
                                    <span><strong>Stop fake holds with an online token deposit:</strong> Set an online token % per turf (default 10%) before the slot locks — even when the balance is paid at the turf.</span>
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
                            <td class="fw-semibold text-dark">Free to join (₹0/month) — single {{ $commissionLabel }}% commission on online bookings</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold text-dark">Booking &amp; Double-Booking Safety</td>
                            <td class="text-muted">Manual phone checks or enquiry-only contact forms</td>
                            <td class="text-dark">Live 24-hour slot calendar that stops double bookings</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold text-dark">Online Payments &amp; Payouts</td>
                            <td class="text-muted">Your own gateway account, KYC paperwork, and developer charges for setup &amp; fixes</td>
                            <td class="text-dark">No gateway account needed — ready checkout, earnings in your wallet, withdraw to your bank</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold text-dark">Time to Go Live</td>
                            <td class="text-muted">Weeks of design and development before the first booking</td>
                            <td class="text-dark">Verify your mobile, publish in minutes — no waiting for manual approval</td>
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
                            <span><strong>Flexible Payment &amp; Player Dashboard:</strong> Pay in full online, or pay a token deposit online and the balance at the venue — any convenience fee is shown before you pay. View receipts, cancel within the cutoff, or raise support tickets free.</span>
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
                        <li><i class="bi bi-check2-circle"></i><span><strong>Minimum Online Deposit:</strong> Free plan bookings pay at least 20% online even when the balance is paid at the turf; on paid plans you choose your own deposit %.</span></li>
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
                        <li><i class="bi bi-check2-circle"></i><span><strong>Default Venue Contact Form:</strong> ready out-of-the-box on every turf microsite and stored cleanly under Enquiries.</span></li>
                        <li><i class="bi bi-check2-circle"></i><span><strong>5-Stage Lead CRM Pipeline:</strong> every venue enquiry auto-enters your pipeline with notes, estimated ₹ values, follow-up dates, and booking conversion stages.</span></li>
                        <li><i class="bi bi-check2-circle"></i><span><strong>Default Checkout Details Form:</strong> collects player name, phone, sport count, add-ons, coupon code, and match notes with zero setup.</span></li>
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
                    <div class="yt-kicker">Payments, Wallet &amp; Withdrawals</div>
                    <h2 class="yt-title-lg mb-3">
                        Collect online payments with zero gateway setup — and withdraw earnings to your bank.
                    </h2>
                    <p class="yt-prose mb-4">
                        You don't need your own Razorpay account. Players pay through YourTurf's verified checkout with UPI, Cards, or NetBanking, and your share is credited to your owner wallet automatically.
                    </p>
                    <ul class="yt-checklist">
                        <li><i class="bi bi-check2-circle"></i><span><strong>Two-stage wallet:</strong> earnings show as Pending as soon as a booking is paid, and move to Available to Withdraw 2 days after the match. Cancellations and refunds adjust automatically before then.</span></li>
                        <li><i class="bi bi-check2-circle"></i><span><strong>Withdraw from ₹500:</strong> request a payout to your bank account and receive it with a UTR reference and receipt. Bank and PAN details are only needed when you withdraw.</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Every payment is verified with Razorpay before slots confirm, blocking fake screenshots. Record Cash/UPI at reception alongside, and download clean revenue reports.</span></li>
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
                <h2 class="yt-title-lg mb-2">Every tool included for daily turf operations.</h2>
                <p class="yt-prose-wide mb-0">
                    No locked tiers or add-on subscriptions — every capability is available inside your owner workspace from day one.
                </p>
            </div>

            <div class="yt-module-grid">
                <div class="yt-module-item">
                    <h4>Services &amp; Session Packages</h4>
                    <p>List fixed packages like Box Cricket Hours, Football Matches, or Coaching Drills directly on your venue page with zero upgrade fees.</p>
                </div>
                <div class="yt-module-item">
                    <h4>Staff Accounts &amp; Daily Attendance</h4>
                    <p>Add ground supervisors and evening desk managers, set shift timings and working days, and mark daily attendance cleanly.</p>
                </div>
                <div class="yt-module-item">
                    <h4>Email Booking Alerts (SMTP)</h4>
                    <p>Connect your business email or Gmail SMTP to send automatic booking confirmations, cancellations, and 2-hour match reminders.</p>
                </div>
                <div class="yt-module-item">
                    <h4>Verified Listings, Live in Minutes</h4>
                    <p>Mobile OTP and duplicate-location checks keep fake venues out — so verified turfs publish smoothly without waiting on manual reviews.</p>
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
         7. SIMPLE SINGLE-COMMISSION PRICING
         ========================================================= -->
    <section id="pricing" class="yt-section yt-section--stone">
        <div class="container">
            <div class="mb-5">
                <div class="yt-kicker">Simple, Single-Commission Pricing</div>
                <h2 class="yt-title-lg mb-2">₹0 monthly subscription. One transparent online commission.</h2>
                <p class="yt-prose mb-0">
                    No monthly retainers and no tiered lockouts. Players join completely free (₹0) and owners verify their account {{ $ownerSignupFeeVal > 0 ? 'once for ₹' . $ownerSignupFeeLabel : 'free' }} — we only charge a single <strong>{{ $commissionLabel }}% commission</strong> on online bookings processed through YourTurf.
                </p>
            </div>

            <div class="row g-4 align-items-stretch">
                <div class="col-lg-7">
                    <div class="yt-plan-card yt-plan-card--popular h-100">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="h4 fw-bold mb-0">All-Inclusive Turf Partner</h3>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Everything Included</span>
                        </div>
                        <p class="small text-muted mb-4">
                            Full turf management, online bookings, custom venue website, CRM, and payout wallet — unlocked immediately with zero recurring monthly fee.
                        </p>

                        <div class="mb-4 pb-4 border-bottom d-flex flex-wrap align-items-baseline justify-content-between gap-3">
                            <div>
                                <div class="d-flex align-items-baseline gap-2">
                                    <span class="yt-plan-price">{{ $commissionLabel }}%</span>
                                    <span class="small text-muted fw-semibold">commission on online bookings</span>
                                </div>
                                <div class="small text-success fw-semibold mt-1">
                                    ₹0/month fixed fee &bull; {{ $ownerSignupFeeVal > 0 ? '₹' . $ownerSignupFeeLabel . ' one-time owner verification' : '₹0 owner signup' }} &bull; ₹0 walk-in counter fee
                                </div>
                            </div>
                            <a href="{{ route('register', ['account_type' => 'owner']) }}" class="btn btn-primary px-4 py-2">
                                {{ $ownerSignupFeeVal > 0 ? 'Verify & Register — ₹' . $ownerSignupFeeLabel : 'Register Turf Free' }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>

                        <div class="row g-2 small">
                            <div class="col-md-6">
                                <ul class="yt-checklist mb-0">
                                    <li><i class="bi bi-check2-circle"></i><span>Unlimited Turfs, Grounds &amp; Staff</span></li>
                                    <li><i class="bi bi-check2-circle"></i><span>Branded Microsite, Colors &amp; Gallery</span></li>
                                    <li><i class="bi bi-check2-circle"></i><span>24-Hour Multi-Select Slots &amp; Overnight Rules</span></li>
                                    <li><i class="bi bi-check2-circle"></i><span>Services, Add-ons &amp; Promo Coupons</span></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="yt-checklist mb-0">
                                    <li><i class="bi bi-check2-circle"></i><span>Venue Contact Form &amp; 5-Stage Lead CRM</span></li>
                                    <li><i class="bi bi-check2-circle"></i><span>Analytics Dashboard &amp; CSV Reports</span></li>
                                    <li><i class="bi bi-check2-circle"></i><span>Automated Email Alerts (Custom SMTP)</span></li>
                                    <li><i class="bi bi-check2-circle"></i><span>Payout Wallet &amp; Direct Bank Withdrawals</span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="yt-plan-card h-100">
                        <h4 class="fw-bold mb-1">Fee &amp; Payout Breakdown</h4>
                        <p class="small text-muted mb-4">Clear numbers configured by the platform — no surprises.</p>

                        <div class="d-grid gap-3 small flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                                <span class="text-muted">Owner Monthly Subscription</span>
                                <strong class="text-success">₹0 / month</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                                <span class="text-muted">One-Time Owner Verification</span>
                                <strong class="text-dark">{{ $ownerSignupFeeVal > 0 ? '₹' . $ownerSignupFeeLabel . ' (anti-spam)' : '₹0 (Free)' }}</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                                <span class="text-muted">Player / Customer Signup</span>
                                <strong class="text-success">₹0 (Free)</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                                <span class="text-muted">Online Booking Commission</span>
                                <strong class="text-dark">{{ $commissionLabel }}%</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                                <span class="text-muted">Player Gateway Fee</span>
                                <strong class="text-dark">{{ $convLabel }}% (min ₹{{ $minConvLabel }})</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                                <span class="text-muted">Walk-in / Desk Bookings</span>
                                <strong class="text-success">0% (Free)</strong>
                            </div>
                            <div class="bg-light border rounded-3 p-3">
                                <div class="fw-semibold text-dark mb-1">Example: ₹{{ number_format($exampleBookingTotal, 0) }} Online Booking</div>
                                <div class="text-muted">
                                    Platform deducts <strong>₹{{ number_format($exampleCommission, 0) }}</strong> ({{ $commissionLabel }}%) and credits <strong>₹{{ number_format($exampleOwnerNet, 0) }}</strong> straight to your Payout Wallet.
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <a href="{{ route('register', ['account_type' => 'owner']) }}" class="btn btn-dark flex-grow-1 py-2">{{ $ownerSignupFeeVal > 0 ? 'Register Turf — ₹' . $ownerSignupFeeLabel : 'Start Free' }}</a>
                            <a href="{{ route('turfs.index') }}" class="btn btn-outline-dark py-2 px-3">Explore Turfs</a>
                        </div>
                    </div>
                </div>
            </div>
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
                        Everything from pricing and commission to payouts, deposits, and how venue verification works.
                    </p>
                    <a href="#contact" class="btn btn-outline-dark px-4">Still have a question? Contact us</a>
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
                                    Players register completely free (₹0) with email OTP verification and can immediately book slots, bookmark turfs, post reviews, and manage reservations. Turf owners verify their email and complete a one-time {{ $ownerSignupFeeVal > 0 ? '₹' . $ownerSignupFeeLabel . ' Razorpay verification' : '₹0 check' }} to prevent fake listings, then launch unlimited turfs through the 6-step setup wizard — verified venues publish automatically.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item yt-faq-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    How does the single-commission pricing work? What do I pay?
                                </button>
                            </h3>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#homeFaqAccordion">
                                <div class="accordion-body">
                                    There is no monthly fee or paid plan. You pay a single {{ $commissionLabel }}% commission only on bookings paid online, and players pay a small gateway convenience fee at checkout ({{ $convLabel }}%, minimum ₹{{ $minConvLabel }}). On a ₹{{ number_format($exampleBookingTotal, 0) }} online booking, ₹{{ number_format($exampleOwnerNet, 0) }} is credited to your wallet. Counter cash bookings cost ₹0.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item yt-faq-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    Do I need my own Razorpay account or any developer code?
                                </button>
                            </h3>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#homeFaqAccordion">
                                <div class="accordion-body">
                                    No. All online payments go through YourTurf's verified Razorpay checkout, so there is no gateway onboarding or coding on your side. Your share of every booking is credited to your owner wallet automatically, ready to withdraw to your bank.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item yt-faq-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                    When can I withdraw my earnings?
                                </button>
                            </h3>
                            <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#homeFaqAccordion">
                                <div class="accordion-body">
                                    Earnings show as <strong>Pending</strong> as soon as a booking is paid, and move to <strong>Available to Withdraw</strong> 2 days after the match is played. Request a withdrawal from ₹500 once you add your bank account, IFSC, account holder name, and PAN; the payout is sent to your bank with a UTR reference and receipt.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item yt-faq-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                    Can I stop fake pay-at-turf bookings?
                                </button>
                            </h3>
                            <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#homeFaqAccordion">
                                <div class="accordion-body">
                                    Yes. You can set an <strong>On-Arrival Min Deposit (%)</strong> per turf (e.g. 10% or 20%) so players pay a token online before the slots lock and settle the remaining balance at the turf counter.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item yt-faq-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq6">
                                    Are Services, Coupons, Lead CRM, and multiple turfs included?
                                </button>
                            </h3>
                            <div id="faq6" class="accordion-collapse collapse" data-bs-parent="#homeFaqAccordion">
                                <div class="accordion-body">
                                    Yes. Every active owner gets unlimited turfs, grounds, staff shifts, coaching services, promo coupons, analytics &amp; CSV reports, email SMTP alerts, and the 5-stage Lead CRM pipeline included from day one — with zero monthly fees.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         8b. CONTACT THE PLATFORM TEAM (general enquiries → Admin)
         ========================================================= -->
    <section id="contact" class="yt-section yt-section--stone">
        <div class="container">
            <div class="row g-5 align-items-start">
                <div class="col-lg-5">
                    <div class="yt-kicker">Contact</div>
                    <h2 class="yt-title-lg mb-3">Talk to the YourTurf team.</h2>
                    <p class="yt-prose mb-4">
                        Questions about listing your turf, commission, payouts, or a booking you made? Send us a message and a real person will reply — usually within one working day.
                    </p>
                    <p class="small text-muted mb-4">
                        Looking to book a specific venue? Use the enquiry form on that venue's page so the message goes straight to the venue team.
                    </p>
                    <div class="yt-contact-details">
                        <div class="yt-contact-line">
                            <span class="yt-contact-icon"><i class="bi bi-envelope"></i></span>
                            <div>
                                <div class="small text-muted">Email</div>
                                <a href="mailto:{{ setting('contact_email', 'support@saimantech.in') }}" class="fw-semibold text-dark text-decoration-none">{{ setting('contact_email', 'support@saimantech.in') }}</a>
                            </div>
                        </div>
                        <div class="yt-contact-line">
                            <span class="yt-contact-icon"><i class="bi bi-telephone"></i></span>
                            <div>
                                <div class="small text-muted">Phone</div>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', setting('contact_phone', '+91 98250 00112')) }}" class="fw-semibold text-dark text-decoration-none">{{ setting('contact_phone', '+91 98250 00112') }}</a>
                            </div>
                        </div>
                        <div class="yt-contact-line">
                            <span class="yt-contact-icon"><i class="bi bi-geo-alt"></i></span>
                            <div>
                                <div class="small text-muted">Office</div>
                                <div class="fw-semibold text-dark">{{ setting('office_address', 'Prahlad Nagar, Ahmedabad, Gujarat') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="yt-contact-card">
                        <form method="POST" action="{{ route('contact.store') }}" class="yt-enquiry-form" data-ajax-form>
                            @csrf
                            <div class="alert small mb-3 {{ $errors->any() ? 'alert-danger' : 'd-none' }}" data-form-status role="alert" aria-live="polite">
                                @if ($errors->any())
                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the highlighted fields and try again.
                                @endif
                            </div>

                            {{-- Honeypot: hidden from people, ignored by validation, rejected by the server if filled. --}}
                            <div class="yt-hp-wrap" aria-hidden="true">
                                <label for="siteContactWebsite">Leave this field empty</label>
                                <input type="text" id="siteContactWebsite" name="website" class="yt-hp" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="siteContactName" class="form-label small fw-semibold">Full name <span class="text-danger">*</span></label>
                                    <input type="text" id="siteContactName" name="name" class="form-control @error('name') is-invalid @enderror"
                                           value="{{ old('name', auth()->user()?->name) }}" placeholder="e.g. Rohan Patel"
                                           autocomplete="name" minlength="2" maxlength="120" required>
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="siteContactEmail" class="form-label small fw-semibold">Email address <span class="text-danger">*</span></label>
                                    <input type="email" id="siteContactEmail" name="email" class="form-control @error('email') is-invalid @enderror"
                                           value="{{ old('email', auth()->user()?->email) }}" placeholder="you@example.com"
                                           autocomplete="email" maxlength="160" required>
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="siteContactPhone" class="form-label small fw-semibold">Phone / WhatsApp <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="tel" id="siteContactPhone" name="phone" class="form-control @error('phone') is-invalid @enderror"
                                           value="{{ old('phone', auth()->user()?->phone) }}" placeholder="+91 98765 43210"
                                           autocomplete="tel" inputmode="tel" maxlength="20">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="siteContactTopic" class="form-label small fw-semibold">What is it about? <span class="text-danger">*</span></label>
                                    <select id="siteContactTopic" name="topic" class="form-select @error('topic') is-invalid @enderror" required>
                                        <option value="">Choose a topic…</option>
                                        @foreach (\App\Models\ContactMessage::TOPICS as $topicKey => $topicLabel)
                                            <option value="{{ $topicKey }}" @selected(old('topic') === $topicKey)>{{ $topicLabel }}</option>
                                        @endforeach
                                    </select>
                                    @error('topic')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-baseline">
                                        <label for="siteContactMessage" class="form-label small fw-semibold">Message <span class="text-danger">*</span></label>
                                        <small class="text-muted" data-char-count-for="siteContactMessage"></small>
                                    </div>
                                    <textarea id="siteContactMessage" name="message" rows="5" class="form-control @error('message') is-invalid @enderror"
                                              placeholder="Tell us how we can help…" minlength="10" maxlength="2000" required>{{ old('message') }}</textarea>
                                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3 pt-1">
                                    <small class="text-muted">We'll only use your details to reply to this message.</small>
                                    <button type="submit" class="btn btn-primary px-4 py-2">
                                        <i class="bi bi-send me-2"></i>Send message
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         9. FINAL CONVERSION BAND
         ========================================================= -->
    <section class="yt-section">
        <div class="container">
            <div class="yt-cta-band">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <div class="yt-kicker">Ready to Start</div>
                        <h2 class="yt-title-lg mb-2">Launch your branded turf page or book a match slot today.</h2>
                        <p class="yt-prose mb-0">
                            {{ $ownerSignupFeeVal > 0 ? 'Verify once for ₹' . $ownerSignupFeeLabel . ' — ' : '' }}₹0/month forever and live in minutes — or create a free player account to book courts across verified venues.
                        </p>
                    </div>
                    <div class="col-lg-5 d-flex flex-wrap justify-content-lg-end gap-2">
                        <a href="{{ route('register', ['account_type' => 'owner']) }}" class="btn btn-primary px-4 py-2">
                            {{ $ownerSignupFeeVal > 0 ? 'Register Your Turf — ₹' . $ownerSignupFeeLabel : 'List Your Turf Free' }}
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
        // Interactive 30-min Slot & 20% Deposit Demo Preview
        const demoWrap = document.getElementById('homeDemoSlots');
        const summaryEl = document.getElementById('homeDemoSummary');
        const depositEl = document.getElementById('homeDemoDeposit');
        const totalEl = document.getElementById('homeDemoTotal');
        const recalcDemo = () => {
            if (!demoWrap) return;
            const selected = Array.from(demoWrap.querySelectorAll('.yt-demo-slot.is-selected'));
            const count = selected.length;
            const subtotal = selected.reduce((sum, el) => sum + Number(el.getAttribute('data-rate') || 0), 0);
            const deposit = Math.round(subtotal * 0.20);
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
    });
</script>
@endpush
