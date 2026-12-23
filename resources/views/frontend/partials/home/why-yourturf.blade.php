<!-- =========================================================
     FLAGSHIP SECTION: WHY YOURTURF (6 CRISP, HIGH-IMPACT REASONS)
     ========================================================= -->
<section id="why-yourturf" class="yt-section yt-section--stone">
    <div class="container">
        <div class="row align-items-end g-4 mb-5">
            <div class="col-lg-8">
                <div class="yt-kicker">Why YourTurf</div>
                <h2 class="yt-title-xl mb-3" style="font-size: clamp(1.95rem, 3.3vw, 2.75rem);">
                    Six practical reasons turf owners switch to YourTurf and never go back to registers.
                </h2>
                <p class="yt-prose-wide mb-0">
                    Every part of YourTurf is built around real turf business needs — from launching an affordable website to stopping fake last-minute bookings and organizing every player enquiry.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('register', ['account_type' => 'owner']) }}" class="btn btn-primary px-4 py-2">
                    Launch Your Turf Today <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <!-- Wide Flagship Photography Frame -->
        <div class="yt-why-banner-photo mb-5">
            <img src="{{ asset('images/marketing-why-yourturf-complex.jpg') }}" alt="Smiling Indian turf manager reviewing live booking schedules beside active box cricket and football matches">
        </div>

        <div class="yt-why-chapter">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-4">
                    <div class="yt-why-sticky">
                        <div class="yt-why-chapter-num">Built For Real Arenas</div>
                        <h3 class="yt-title-lg mb-3" style="font-size: 1.65rem;">
                            Simple for your staff, effortless for your players.
                        </h3>
                        <p class="yt-prose small mb-4">
                            Manage everything from one clean dashboard — whether you run one evening box cricket pitch or multiple sports venues.
                        </p>
                        <a href="{{ route('turfs.index') }}" class="btn btn-outline-dark btn-sm px-3 py-2">
                            See Live Venue Pages &rarr;
                        </a>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="yt-why-points">
                        @php
                            $whySignupFee = (float) setting('owner_signup_verification_fee', 49);
                            $whyCommission = rtrim(rtrim(number_format((float) setting('platform_commission_percent', 4), 2, '.', ''), '0'), '.');
                        @endphp
                        <div class="yt-why-point">
                            <span class="yt-why-num-badge">01</span>
                            <div>
                                <h4>Launch for ₹{{ $whySignupFee > 0 ? number_format($whySignupFee, 0) : '0' }} Instead of Paying Agencies Lakhs</h4>
                                <p>Activate your turf account {{ $whySignupFee > 0 ? 'once for ₹' . number_format($whySignupFee, 0) : 'free at ₹0' }} with ₹0/month fixed fees and a single transparent {{ $whyCommission }}% commission on online bookings — everything unlocked from day one.</p>
                            </div>
                        </div>

                        <div class="yt-why-point">
                            <span class="yt-why-num-badge">02</span>
                            <div>
                                <h4>Your Own Custom-Branded Turf Website</h4>
                                <p>Pick your own primary and secondary brand colors, add your logo, hero banner, gallery photos, map location, and social media links without touching any code.</p>
                            </div>
                        </div>

                        <div class="yt-why-point">
                            <span class="yt-why-num-badge">03</span>
                            <div>
                                <h4>24-Hour Slot Scheduling &amp; Smart Peak Pricing</h4>
                                <p>Let players book 30-minute, 1-hour, or multi-hour continuous slots — including late-night hours past midnight — with separate morning discounts, peak floodlight rates, and weekend prices.</p>
                            </div>
                        </div>

                        <div class="yt-why-point">
                            <span class="yt-why-num-badge">04</span>
                            <div>
                                <h4>Stop Double Bookings &amp; Fake Cash-on-Arrival Holds</h4>
                                <p>Walk-in counter bookings and online reservations stay synced automatically. Set an online token deposit per turf (default 10%) even when Pay at Turf is allowed, so no one blocks prime hours for free and cancels last minute.</p>
                            </div>
                        </div>

                        <div class="yt-why-point">
                            <span class="yt-why-num-badge">05</span>
                            <div>
                                <h4>Never Lose a Tournament, Academy, or Group Enquiry</h4>
                                <p>Every message from your venue contact form and booking checkout saves neatly in one place, with clear follow-up stages to turn enquiries into confirmed matches.</p>
                            </div>
                        </div>

                        <div class="yt-why-point">
                            <span class="yt-why-num-badge">06</span>
                            <div>
                                <h4>Get Paid Without Any Gateway Setup</h4>
                                <p>Players pay by UPI, Cards, or NetBanking through verified Razorpay checkout, and your earnings land in your YourTurf wallet, ready to withdraw to your bank. Counter cash tracking, staff shifts, promo coupons, email SMTP alerts, and free player accounts are built in.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>