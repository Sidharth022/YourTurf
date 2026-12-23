<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $turf->name)</title>
    @include('partials.favicon', ['customIcon' => $turf->logoUrl(), 'themeColor' => $turf->themePrimaryColor()])
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/lightgallery@2.8.3/css/lightgallery-bundle.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/turf-microsite.css') }}" rel="stylesheet">
    <script>if ('IntersectionObserver' in window) document.documentElement.classList.add('js-reveal');</script>
    <style>
        :root {
            --turf-primary: {{ $turf->themePrimaryColor() }};
            --turf-primary-rgb: {{ $turf->primaryRgb() }};
            --turf-primary-contrast: {{ $turf->primaryContrastColor() }};
            --turf-primary-text: {{ $turf->primaryTextColor() }};
            --turf-secondary: {{ $turf->themeSecondaryColor() }};
            --turf-secondary-rgb: {{ $turf->secondaryRgb() }};
            --turf-secondary-contrast: {{ $turf->secondaryContrastColor() }};
        }
    </style>
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100 turf-microsite" data-bs-spy="scroll" data-bs-target="#micrositeNavLinks" data-bs-offset="120" tabindex="0">

    <!-- Custom Fixed Microsite Header -->
    <header class="microsite-header navbar navbar-expand-lg" id="micrositeHeader">
        <div class="container">
            <a class="microsite-brand" href="#banner">
                @if ($turf->logoUrl())
                    <img src="{{ $turf->logoUrl() }}" alt="{{ $turf->name }}" class="microsite-logo-img">
                @else
                    <span class="microsite-logo-monogram">{{ strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $turf->name), 0, 2) ?: 'TF') }}</span>
                @endif
                <span>
                    <span class="microsite-brand-title d-block">{{ $turf->name }}</span>
                    <span class="microsite-brand-sub">{{ $turf->city }}, {{ $turf->state }}</span>
                </span>
            </a>

            <button class="navbar-toggler microsite-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#micrositeNavbar" aria-controls="micrositeNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list fs-4"></i>
            </button>

            <div class="collapse navbar-collapse" id="micrositeNavbar">
                <ul class="navbar-nav mx-auto gap-lg-1 mb-2 mb-lg-0" id="micrositeNavLinks">
                    <li class="nav-item">
                        <a class="nav-link microsite-nav-link active" href="#banner">Banner</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link microsite-nav-link" href="#booking">Book &amp; Venue</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link microsite-nav-link" href="#services">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link microsite-nav-link" href="#portfolio">Portfolio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link microsite-nav-link" href="#contact">Contact</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    @auth
                        <a href="{{ dashboard_url() }}" class="btn btn-sm btn-micro-dash d-none d-xl-inline-flex px-3 py-2">
                            Dashboard
                        </a>
                    @endauth
                    <a href="{{ route('turfs.book', $turf) }}" class="btn btn-sm btn-turf-primary px-3 py-2">
                        <i class="bi bi-calendar2-check me-1"></i>Book Slots
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <!-- Single Copyright Line Footer (No Global Footer Columns) -->
    <footer class="microsite-footer">
        <div class="container d-flex flex-wrap justify-content-center justify-content-md-between align-items-center gap-2 text-center">
            <span>&copy; {{ date('Y') }} {{ $turf->name }}. All rights reserved.</span>
            @include('partials.venue-policy-links', ['turf' => $turf, 'class' => 'justify-content-center'])
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js" integrity="sha384-INLNT6YPpjCRFM2xpOexEE3T4i2mIigf+Kr19b7a59RFtrVBZQzZWXkGuiMA/q1r" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/ajax-forms.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/lightgallery@2.8.3/lightgallery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lightgallery@2.8.3/plugins/zoom/lg-zoom.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lightgallery@2.8.3/plugins/thumbnail/lg-thumbnail.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const header = document.getElementById('micrositeHeader');
            const hero = document.getElementById('banner');
            const toggleScrolled = () => {
                if (!header) return;
                header.classList.toggle('is-scrolled', window.scrollY > 36);
            };
            toggleScrolled();
            window.addEventListener('scroll', toggleScrolled, { passive: true });
            if (hero) requestAnimationFrame(() => hero.classList.add('is-ready'));

            // Reveal sections gracefully on scroll
            const reveals = document.querySelectorAll('[data-reveal]');
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.08 });
                reveals.forEach((el) => observer.observe(el));
            } else {
                reveals.forEach((el) => el.classList.add('is-visible'));
            }

            // Initialize LightGallery on Portfolio Showcase (includes hidden +More slides)
            const galleryEl = document.getElementById('turfLightGallery');
            const openAllGalleryBtn = document.getElementById('openAllGalleryBtn');
            if (galleryEl && typeof lightGallery === 'function') {
                const lgInstance = lightGallery(galleryEl, {
                    selector: '.lg-gallery-item',
                    plugins: [lgZoom, lgThumbnail],
                    speed: 350,
                    download: false,
                });

                if (openAllGalleryBtn) {
                    openAllGalleryBtn.addEventListener('click', () => {
                        lgInstance.openGallery(0);
                    });
                }
            }

            // Highlight active nav link and close mobile navbar on anchor click
            const navLinks = document.querySelectorAll('.microsite-nav-link');
            const navCollapse = document.getElementById('micrositeNavbar');
            navLinks.forEach((link) => {
                link.addEventListener('click', () => {
                    if (navCollapse && navCollapse.classList.contains('show')) {
                        bootstrap.Collapse.getOrCreateInstance(navCollapse).hide();
                    }
                });
            });

            @if (session('success'))
                if (typeof Toastify === 'function') {
                    Toastify({
                        text: @json(session('success')),
                        duration: 4200,
                        gravity: 'top',
                        position: 'right',
                        style: {
                            background: 'var(--turf-primary)',
                            color: 'var(--turf-primary-contrast)',
                            borderRadius: '10px',
                        }
                    }).showToast();
                }
            @endif
        });
    </script>
    @stack('scripts')
</body>
</html>
