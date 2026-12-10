<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="yt-locations-states-url" content="{{ route('locations.states') }}">
    <meta name="yt-locations-cities-url" content="{{ route('locations.cities') }}">
    <title>@yield('title', 'Authentication') - {{ setting('site_name', 'YourTurf') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <style>
        .auth-split-shell {
            min-height: 100vh;
            background: #FFFFFF;
        }
        .auth-visual-pane {
            position: relative;
            background: #111827;
            color: #FFFFFF;
            min-height: 100%;
            overflow: hidden;
        }
        .auth-visual-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .auth-visual-overlay {
            position: relative;
            z-index: 2;
            height: 100%;
            background: linear-gradient(180deg, rgba(17, 24, 39, 0.55) 0%, rgba(17, 24, 39, 0.15) 45%, rgba(17, 24, 39, 0.85) 100%);
        }
        .auth-form-pane {
            background: #F7F8FA;
            min-height: 100vh;
        }
        .auth-form-card {
            max-width: 590px;
            width: 100%;
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="container-fluid p-0 auth-split-shell">
        <div class="row g-0 min-vh-100">
            <!-- LEFT SIDE: Real Sports Turf Photography -->
            <div class="col-lg-6 d-none d-lg-block auth-visual-pane">
                <img
                    src="{{ asset('images/turf-hero-pitch.jpg') }}"
                    onerror="this.onerror=null;this.src='{{ asset('images/turf-auth-hero.svg') }}';"
                    alt="Floodlit Cricket & Football Turf Pitch"
                    class="auth-visual-bg"
                >
                <div class="auth-visual-overlay d-flex flex-column justify-content-between p-5">
                    <div>
                        <a href="{{ route('home') }}" class="text-decoration-none">
                            @include('partials.brand-logo', ['variant' => 'light', 'height' => 34, 'fontSize' => '1.3rem'])
                        </a>
                    </div>

                    <div class="mt-auto" style="max-width: 460px;">
                        <p class="text-uppercase small fw-semibold text-white-50 mb-2" style="letter-spacing: 0.08em;">
                            Cricket &amp; Football Venues &bull; Multi-Tenant SaaS
                        </p>
                        <h2 class="text-white fw-semibold h2 mb-2" style="letter-spacing: -0.025em;">
                            @yield('hero_title', 'Precision operations for modern turf venues.')
                        </h2>
                        <p class="small text-white-50 mb-4">
                            @yield('hero_subtitle', 'Players join free (₹0) to explore turfs, save favourites, and share reviews. Venue Owners unlock 24h scheduling & CRM from ₹200/mo.')
                        </p>
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top border-white border-opacity-25 small text-white-50">
                            <span>{{ setting('footer_text', '© 2026 SaimanTech • YourTurf') }}</span>
                            <span>24h Clock &bull; INR (₹)</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT SIDE: Authentication Form -->
            <div class="col-lg-6 d-flex align-items-center justify-content-center p-3 p-sm-4 p-lg-5 auth-form-pane">
                <div class="auth-form-card">
                    <div class="text-center mb-4 d-lg-none">
                        <a href="{{ route('home') }}" class="text-decoration-none">
                            @include('partials.brand-logo', ['variant' => 'full', 'height' => 32, 'fontSize' => '1.35rem'])
                        </a>
                    </div>

                    <div class="card border shadow-sm" style="border-radius: 12px;">
                        <div class="card-body p-4 p-md-5">
                            @include('partials.alerts')
                            @yield('content')
                        </div>
                    </div>

                    <div class="text-center mt-3 small">
                        <a href="{{ route('home') }}" class="text-muted text-decoration-none">
                            <i class="bi bi-arrow-left me-1"></i> Return to {{ setting('site_name', 'YourTurf') }} Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/main.js') }}"></script>
    <script src="{{ asset('assets/js/location-picker.js') }}"></script>
    @stack('scripts')
</body>
</html>
