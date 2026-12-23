<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="yt-locations-states-url" content="{{ route('locations.states') }}">
    <meta name="yt-locations-cities-url" content="{{ route('locations.cities') }}">
    <title>@yield('title', 'Authentication') - {{ setting('site_name', 'YourTurf') }}</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/app-panel.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="yt-app yt-auth">
    <div class="auth-shell">
        <!-- Brand / visual panel (desktop) -->
        <aside class="auth-visual">
            <img
                src="{{ asset('images/turf-hero-pitch.jpg') }}"
                onerror="this.onerror=null;this.src='{{ asset('images/turf-auth-hero.svg') }}';"
                alt=""
                aria-hidden="true"
                class="auth-visual-bg"
            >

            <a href="{{ route('home') }}" class="text-decoration-none">
                @include('partials.brand-logo', ['variant' => 'light', 'height' => 32, 'fontSize' => '1.25rem'])
            </a>

            <div class="auth-quote">
                <h2>@yield('hero_title', 'Precision operations for modern turf venues.')</h2>
                <p>@yield('hero_subtitle', 'Players join free to explore turfs, save favourites and share reviews. Venue owners launch free (4% per online booking) or step down to 0% on Pro.')</p>

                <ul class="auth-points">
                    <li><i class="bi bi-check-lg"></i><span>Real-time slot booking with 24-hour scheduling</span></li>
                    <li><i class="bi bi-check-lg"></i><span>Secure payments and automated invoices via Razorpay</span></li>
                    <li><i class="bi bi-check-lg"></i><span>One workspace for admins, venue owners and players</span></li>
                </ul>

                <div class="auth-visual-foot">
                    <span>{{ setting('footer_text', '© 2026 SaimanTech • YourTurf') }}</span>
                    <span>Cricket &amp; football venues</span>
                </div>
            </div>
        </aside>

        <!-- Form panel -->
        <main class="auth-panel">
            <div class="auth-panel-top">
                <a href="{{ route('home') }}" class="auth-mobile-brand text-decoration-none">
                    @include('partials.brand-logo', ['variant' => 'full', 'height' => 28, 'fontSize' => '1.0625rem'])
                </a>
                <a href="{{ route('home') }}" class="auth-back">
                    <i class="bi bi-arrow-left"></i> Back to website
                </a>
            </div>

            <div class="auth-panel-body">
                <div class="auth-form-wrap" style="--auth-width: @yield('auth_width', '420px');">
                    @include('partials.alerts')
                    @yield('content')
                </div>
            </div>

            <div class="auth-panel-foot">
                {{ setting('site_name', 'YourTurf') }} &middot; Sports venue management &middot; Prices in INR (₹)
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/main.js') }}"></script>
    <script src="{{ asset('assets/js/location-picker.js') }}"></script>
    @stack('scripts')
</body>
</html>
