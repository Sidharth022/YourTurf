<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="yt-locations-states-url" content="{{ route('locations.states') }}">
    <meta name="yt-locations-cities-url" content="{{ route('locations.cities') }}">
    <title>@yield('title', setting('site_name', 'YourTurf')) - Sports Venue Platform</title>
    @include('partials.favicon')
    @stack('meta')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:ital,wght@0,500;0,600;0,700;0,800;1,800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100 yt-website">
    <nav class="navbar navbar-expand-lg ts-public-navbar sticky-top">
        <div class="container py-2">
            <a class="navbar-brand text-decoration-none me-lg-0" href="{{ route('home') }}">
                @include('partials.brand-logo', ['variant' => 'full', 'height' => 44, 'fontSize' => '1.5rem'])
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active fw-semibold text-dark' : '' }}" href="{{ route('home') }}">Overview</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}#why-yourturf">Why YourTurf</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}#pricing">Pricing</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}#contact">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('turfs.*') ? 'active fw-semibold text-dark' : '' }}" href="{{ route('turfs.index') }}">Explore Turfs</a>
                    </li>
                </ul>
                <div class="d-flex gap-2 align-items-center ts-nav-actions">
                    @auth
                        <a href="{{ dashboard_url() }}" class="btn btn-primary btn-sm px-3">
                            Go to Dashboard
                        </a>
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Sign Out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm px-3">Sign In</a>
                        <a href="{{ route('register', ['account_type' => 'owner']) }}" class="btn btn-primary btn-sm px-3">Register Turf</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @if ($errors->any())
            <div class="container pt-3">
                @include('partials.alerts')
            </div>
        @else
            @include('partials.alerts')
        @endif
        @yield('content')
    </main>

    <footer class="bg-white border-top py-4 mt-5">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
            <div class="d-flex align-items-center gap-3">
                @include('partials.brand-logo', ['variant' => 'full', 'height' => 24, 'fontSize' => '0.95rem'])
                <span>&bull; {{ setting('company_name', 'SaimanTech') }}</span>
            </div>
            <div class="d-flex gap-3">
                <a href="{{ route('home') }}" class="text-muted">Overview</a>
                <a href="{{ route('turfs.index') }}" class="text-muted">Venues</a>
                <a href="{{ route('home') }}#contact" class="text-muted">Contact</a>
                <a href="{{ route('login') }}" class="text-muted">Sign In</a>
                <a href="{{ route('register') }}" class="text-muted">Register</a>
            </div>
        </div>
        <div class="container mt-3 pt-3 border-top d-flex flex-wrap justify-content-between gap-2 small text-muted">
            <span>&copy; {{ date('Y') }} {{ setting('company_name', 'SaimanTech') }}. All rights reserved.</span>
            <nav class="yt-policy-links" aria-label="Legal">
                <a href="{{ route('legal.terms') }}">Terms &amp; Conditions</a>
                <a href="{{ route('legal.privacy') }}">Privacy Policy</a>
                <a href="{{ route('legal.refund') }}">Refund &amp; Return Policy</a>
            </nav>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js" integrity="sha384-INLNT6YPpjCRFM2xpOexEE3T4i2mIigf+Kr19b7a59RFtrVBZQzZWXkGuiMA/q1r" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/main.js') }}"></script>
    <script src="{{ asset('assets/js/location-picker.js') }}"></script>
    <script src="{{ asset('assets/js/ajax-forms.js') }}"></script>
    @stack('scripts')
</body>
</html>
