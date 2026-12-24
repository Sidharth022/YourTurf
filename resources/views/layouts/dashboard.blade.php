<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="yt-locations-states-url" content="{{ route('locations.states') }}">
    <meta name="yt-locations-cities-url" content="{{ route('locations.cities') }}">
    <title>@yield('title', 'Workspace') - {{ setting('site_name', 'YourTurf') }}</title>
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
<body class="yt-app">
    @php
        $authUser = auth()->user();
        $roleLabel = $authUser->isAdmin() ? 'Administrator' : ($authUser->isOwner() ? 'Venue Owner' : 'Player');
        $initials = collect(preg_split('/\s+/', trim($authUser->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    @endphp

    <!-- Topbar -->
    <header class="ts-topbar">
        <button class="ts-icon-btn d-lg-none me-2" id="sidebarToggle" type="button" aria-label="Open menu">
            <i class="bi bi-list fs-5"></i>
        </button>

        <a class="navbar-brand text-decoration-none" href="{{ dashboard_url() }}">
            @include('partials.brand-logo', ['variant' => 'full', 'height' => 28, 'fontSize' => '1.0625rem'])
        </a>

        <span class="role-pill d-none d-sm-inline-flex">{{ $roleLabel }} workspace</span>

        <div class="ms-auto d-flex align-items-center gap-1">
            <a href="{{ route('turfs.index') }}" class="ts-topbar-link d-none d-md-inline-flex">
                <i class="bi bi-compass"></i> Explore venues
            </a>
            <a href="{{ route('home') }}" class="ts-topbar-link d-none d-sm-inline-flex" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right"></i> View website
            </a>

            @if ($authUser->isAdmin() || $authUser->isOwner())
                @php $unreadNotifications = $authUser->unreadNotifications()->count(); @endphp
                <div class="dropdown" id="ytNotifications"
                     data-feed-url="{{ route('notifications.feed') }}"
                     data-read-all-url="{{ route('notifications.read-all') }}"
                     data-user-key="{{ substr(hash('sha256', $authUser->id . '|' . config('app.key')), 0, 16) }}">
                    <button type="button" class="ts-icon-btn ts-notif-btn" data-notif-bell data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        <span class="ts-notif-badge {{ $unreadNotifications ? '' : 'd-none' }}" data-notif-count>{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end ts-notif-menu mt-1">
                        <div class="ts-notif-head">
                            <span>Notifications</span>
                            <button type="button" class="btn btn-link btn-sm p-0" data-notif-mark-all {{ $unreadNotifications ? '' : 'disabled' }}>Mark all as read</button>
                        </div>
                        <div class="ts-notif-list" data-notif-list>
                            <div class="ts-notif-empty"><span class="spinner-border spinner-border-sm text-secondary"></span></div>
                        </div>
                        <div class="ts-notif-foot">
                            @if ($authUser->isAdmin())
                                <a href="{{ route('admin.contact-messages.index') }}">View all website enquiries</a>
                            @else
                                <a href="{{ route('owner.enquiries.index') }}">View all venue enquiries</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <span class="ts-topbar-divider d-none d-sm-inline-block"></span>

            <div class="dropdown">
                <a class="ts-user-menu" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                    @if ($authUser->avatar)
                        <img src="{{ asset('storage/' . $authUser->avatar) }}" alt="{{ $authUser->name }}" class="ts-avatar">
                    @else
                        <span class="ts-avatar">{{ $initials ?: 'U' }}</span>
                    @endif
                    <span class="ts-user-meta d-none d-md-block">
                        <span class="ts-user-name d-block">{{ $authUser->name }}</span>
                        <span class="ts-user-role d-block">{{ $roleLabel }}</span>
                    </span>
                    <i class="bi bi-chevron-down d-none d-md-inline"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end mt-1">
                    <li>
                        <div class="ts-dropdown-head">
                            @if ($authUser->avatar)
                                <img src="{{ asset('storage/' . $authUser->avatar) }}" alt="{{ $authUser->name }}" class="ts-avatar ts-avatar-lg">
                            @else
                                <span class="ts-avatar ts-avatar-lg">{{ $initials ?: 'U' }}</span>
                            @endif
                            <div class="min-w-0">
                                <div class="name">{{ $authUser->name }}</div>
                                <div class="email">{{ $authUser->email }}</div>
                            </div>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    @if ($authUser->isCustomer())
                        <li><a class="dropdown-item" href="{{ route('customer.profile.edit') }}"><i class="bi bi-person"></i>My profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('customer.favourites.index') }}"><i class="bi bi-heart"></i>Saved turfs</a></li>
                        <li><a class="dropdown-item" href="{{ route('customer.support.index') }}"><i class="bi bi-headset"></i>Support</a></li>
                    @elseif ($authUser->isOwner())
                        <li><a class="dropdown-item" href="{{ route('owner.profile.edit') }}"><i class="bi bi-building"></i>Business profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('owner.wallet.index') }}"><i class="bi bi-wallet2"></i>Payout wallet</a></li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-shield-lock"></i>Login &amp; security</a></li>
                    @else
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person"></i>My profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('admin.settings.index') }}"><i class="bi bi-gear"></i>Platform settings</a></li>
                    @endif
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i>Sign out</button>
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
        @include('partials.owner-completion-strip')
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="ts-dashboard-footer d-flex flex-wrap justify-content-between align-items-center">
        <span>{{ setting('footer_text', '© 2026 SaimanTech • YourTurf Platform. All rights reserved.') }}</span>
        <span>{{ setting('company_name', 'SaimanTech') }} &middot; Sports venue management</span>
    </footer>

    <!-- Shared Confirm Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border">
                <div class="modal-header border-bottom">
                    <h6 class="modal-title mb-0">Confirm action</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="confirm-message mb-0 text-secondary">Are you sure?</p>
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

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/main.js') }}"></script>
    <script src="{{ asset('assets/js/location-picker.js') }}"></script>
    <script src="{{ asset('assets/js/notifications.js') }}"></script>
    @stack('scripts')
</body>
</html>
