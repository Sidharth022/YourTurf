<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="yt-locations-states-url" content="{{ route('locations.states') }}">
    <meta name="yt-locations-cities-url" content="{{ route('locations.cities') }}">
    <title>@yield('title', 'Workspace') - {{ setting('site_name', 'YourTurf') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <!-- Topbar (Minimal Light Glass Header) -->
    <header class="ts-topbar">
        <button class="btn btn-sm btn-outline-secondary d-lg-none me-2" id="sidebarToggle" type="button" aria-label="Toggle Menu">
            <i class="bi bi-list fs-5"></i>
        </button>

        <a class="navbar-brand text-decoration-none me-3" href="{{ dashboard_url() }}">
            @include('partials.brand-logo', ['variant' => 'full', 'height' => 28, 'fontSize' => '1.05rem'])
        </a>

        <span class="role-pill d-none d-sm-inline-block">{{ ucfirst(auth()->user()->role) }} Workspace</span>

        <div class="ms-auto d-flex align-items-center gap-2">
            <a href="{{ route('turfs.index') }}" class="btn btn-outline-secondary btn-sm d-none d-md-inline-flex align-items-center gap-1">
                <i class="bi bi-compass"></i> Explore Venues
            </a>
            <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm d-none d-sm-inline-flex align-items-center gap-1">
                <i class="bi bi-globe"></i> Website
            </a>

            <div class="dropdown ms-1">
                <a class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle px-2 py-1 rounded-2 border bg-white" href="#" data-bs-toggle="dropdown">
                    @if (auth()->user()->avatar)
                        <img src="{{ asset('storage/' . auth()->user()->avatar) }}" alt="{{ auth()->user()->name }}" class="rounded-circle object-fit-cover" style="width:26px;height:26px;">
                    @else
                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-semibold small" style="width:26px;height:26px;background:#ECFDF5;color:#0F7B56;font-size:0.72rem;">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </div>
                    @endif
                    <span class="ms-2 d-none d-md-inline small fw-medium">{{ auth()->user()->name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="font-size: 0.875rem;">
                    @if (auth()->user()->isCustomer())
                        <li><a class="dropdown-item" href="{{ route('customer.profile.edit') }}"><i class="bi bi-person me-2 text-muted"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('customer.favourites.index') }}"><i class="bi bi-heart me-2 text-muted"></i>Saved Turfs</a></li>
                        <li><a class="dropdown-item" href="{{ route('customer.support.index') }}"><i class="bi bi-headset me-2 text-muted"></i>Support</a></li>
                    @elseif (auth()->user()->isOwner())
                        <li><a class="dropdown-item" href="{{ route('owner.profile.edit') }}"><i class="bi bi-building me-2 text-muted"></i>Business Profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('owner.subscription.index') }}"><i class="bi bi-credit-card me-2 text-muted"></i>Subscription Plan</a></li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-key me-2 text-muted"></i>Login Security</a></li>
                    @else
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2 text-muted"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('admin.settings.index') }}"><i class="bi bi-gear me-2 text-muted"></i>Platform Settings</a></li>
                    @endif
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Collapsible Left Navigation Rail -->
    <div class="ts-sidebar-backdrop" id="sidebarBackdrop"></div>
    <aside class="ts-sidebar" id="tsSidebar">
        @include('partials.sidebar')
    </aside>

    <!-- Main Workspace -->
    <main class="ts-main">
        @include('partials.alerts')
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="ts-dashboard-footer d-flex flex-wrap justify-content-between align-items-center">
        <span>{{ setting('footer_text', '© 2026 SaimanTech • YourTurf Platform. All rights reserved.') }}</span>
        <span>{{ setting('company_name', 'SaimanTech') }} &bull; Multi-Tenant Sports Venue SaaS</span>
    </footer>

    <!-- Shared Confirm Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border">
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-semibold mb-0">Confirm Action</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="confirm-message mb-0 small text-secondary">Are you sure?</p>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm btn-confirm-yes">Proceed</button>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:9999;"></div>
    <template id="toastTemplate">
        <div class="toast align-items-center border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i data-toast-icon class="bi me-2"></i><span data-toast-message></span></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </template>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/main.js') }}"></script>
    <script src="{{ asset('assets/js/location-picker.js') }}"></script>
    @stack('scripts')
</body>
</html>
