@php
    $user = auth()->user();
@endphp

<div class="sidebar-mobile-head d-flex justify-content-between align-items-center border-bottom mb-2 d-lg-none">
    <span class="fw-semibold">Menu</span>
    <button class="ts-icon-btn" id="sidebarClose" type="button" aria-label="Close menu"><i class="bi bi-x-lg"></i></button>
</div>

@if ($user->isAdmin())
    <div class="sidebar-header">Overview</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
    </nav>

    <div class="sidebar-header">Users &amp; Access</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
            <i class="bi bi-people"></i> Users
        </a>
        <a class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">
            <i class="bi bi-shield-lock"></i> Roles &amp; Permissions
        </a>
        <a class="nav-link {{ request()->routeIs('admin.turfs.*') ? 'active' : '' }}" href="{{ route('admin.turfs.index') }}">
            <i class="bi bi-building-check"></i> Turfs &amp; Approvals
        </a>
        @php $newWebsiteEnquiries = \App\Models\ContactMessage::query()->where('status', 'new')->count(); @endphp
        <a class="nav-link justify-content-between {{ request()->routeIs('admin.contact-messages.*') ? 'active' : '' }}" href="{{ route('admin.contact-messages.index') }}">
            <span><i class="bi bi-chat-left-text me-2"></i>Website Enquiries</span>
            @if ($newWebsiteEnquiries)
                <span class="badge bg-success" style="font-size:0.65rem;">{{ $newWebsiteEnquiries }}</span>
            @endif
        </a>
    </nav>

    <div class="sidebar-header">Commission &amp; Payments</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('admin.payment-gateway.*') ? 'active' : '' }}" href="{{ route('admin.payment-gateway.edit') }}">
            <i class="bi bi-bank"></i> Payment Gateway
        </a>
        <a class="nav-link {{ request()->routeIs('admin.payouts.*') ? 'active' : '' }}" href="{{ route('admin.payouts.index') }}">
            <i class="bi bi-wallet2"></i> Owner Payouts
        </a>
        <a class="nav-link {{ request()->routeIs('admin.transactions.*') ? 'active' : '' }}" href="{{ route('admin.transactions.index') }}">
            <i class="bi bi-receipt"></i> Booking Refunds &amp; Ledger
        </a>
    </nav>

    <div class="sidebar-header">System</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
            <i class="bi bi-gear"></i> Platform Settings
        </a>
        <a class="nav-link {{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}" href="{{ route('admin.activity-logs.index') }}">
            <i class="bi bi-clock-history"></i> Activity Logs
        </a>
    </nav>
@elseif ($user->isOwner())
    @php
        $owner = current_owner();
        $commissionRate = (float) setting('platform_commission_percent', 4);
    @endphp

    <div class="ts-tenant-card">
        <div class="tenant-name text-truncate">{{ $owner?->business_name ?? 'Owner Tenant' }}</div>
        <div class="d-flex justify-content-between align-items-center mt-1">
            <span class="tenant-plan d-inline-flex align-items-center gap-1">
                <i class="bi bi-patch-check-fill text-success"></i>Free Partner ({{ rtrim(rtrim(number_format($commissionRate, 2, '.', ''), '0'), '.') }}% fee)
            </span>
            <a href="{{ route('owner.wallet.index') }}">Wallet</a>
        </div>
        @php $completion = $owner ? app(\App\Services\OwnerProfileCompletionService::class)->for($owner) : null; @endphp
        @if ($completion && ! $completion['complete'])
            <a href="{{ route('owner.dashboard') }}#profile-completion" class="yt-completion-mini" data-profile-completion="{{ $completion['percent'] }}">
                <span class="d-flex justify-content-between align-items-center">
                    <span>Profile <strong>{{ $completion['percent'] }}%</strong> complete</span>
                    <span class="yt-completion-mini__left">{{ $completion['total_count'] - $completion['done_count'] }} left</span>
                </span>
                <span class="yt-completion-bar" role="progressbar" aria-label="Profile completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $completion['percent'] }}"><span style="width: {{ $completion['percent'] }}%"></span></span>
            </a>
        @elseif ($completion)
            <div class="yt-completion-mini yt-completion-mini--done"><i class="bi bi-patch-check-fill me-1"></i>Profile 100% complete</div>
        @endif
    </div>

    <div class="sidebar-header">Overview</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}" href="{{ route('owner.dashboard') }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
    </nav>

    <div class="sidebar-header">Bookings &amp; Slots</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('owner.bookings.index', 'owner.bookings.show') ? 'active' : '' }}" href="{{ route('owner.bookings.index') }}">
            <i class="bi bi-calendar2-check"></i> All Bookings
        </a>
        <a class="nav-link {{ request()->routeIs('owner.bookings.calendar') ? 'active' : '' }}" href="{{ route('owner.bookings.calendar') }}">
            <i class="bi bi-calendar3"></i> Booking Calendar
        </a>
        <a class="nav-link {{ request()->routeIs('owner.bookings.create') ? 'active' : '' }}" href="{{ route('owner.bookings.create') }}">
            <i class="bi bi-plus-circle"></i> Manual / Walk-in Booking
        </a>
        <a class="nav-link {{ request()->routeIs('owner.blocks.*') ? 'active' : '' }}" href="{{ route('owner.blocks.index') }}">
            <i class="bi bi-slash-circle"></i> Block Dates &amp; Slots
        </a>
        <a class="nav-link {{ request()->routeIs('owner.bookings.reports') ? 'active' : '' }}" href="{{ route('owner.bookings.reports') }}">
            <i class="bi bi-file-earmark-bar-graph"></i> Booking Reports
        </a>
    </nav>

    <div class="sidebar-header">Venue Setup</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('owner.turfs.index', 'owner.turfs.show') ? 'active' : '' }}" href="{{ route('owner.turfs.index') }}">
            <i class="bi bi-grid-1x2"></i> My Turfs &amp; Grounds
        </a>
        @php $newVenueEnquiries = $owner ? $owner->inquiries()->where('status', 'new')->count() : 0; @endphp
        <a class="nav-link justify-content-between {{ request()->routeIs('owner.enquiries.*') ? 'active' : '' }}" href="{{ route('owner.enquiries.index') }}">
            <span><i class="bi bi-envelope-paper me-2"></i>Venue Enquiries</span>
            @if ($newVenueEnquiries)
                <span class="badge bg-success" style="font-size:0.65rem;">{{ $newVenueEnquiries }}</span>
            @endif
        </a>
        <a class="nav-link {{ request()->routeIs('owner.turfs.wizard.*') ? 'active' : '' }}" href="{{ route('owner.turfs.wizard.create') }}">
            <i class="bi bi-magic"></i> Turf Setup Wizard
        </a>
        <a class="nav-link {{ request()->routeIs('owner.categories.*') ? 'active' : '' }}" href="{{ route('owner.categories.index') }}">
            <i class="bi bi-tags"></i> Sport Categories
        </a>
        <a class="nav-link {{ request()->routeIs('owner.addons.*') ? 'active' : '' }}" href="{{ route('owner.addons.index') }}">
            <i class="bi bi-bag-plus"></i> Paid Add-ons
        </a>
    </nav>

    <div class="sidebar-header">Catalog &amp; Offers</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('owner.services.*') ? 'active' : '' }}" href="{{ route('owner.services.index') }}">
            <i class="bi bi-layers"></i> Services
        </a>
        @if (feature_enabled('coupons'))
        <a class="nav-link {{ request()->routeIs('owner.coupons.*') ? 'active' : '' }}" href="{{ route('owner.coupons.index') }}">
            <i class="bi bi-tag"></i> Promo Coupons
        </a>
        @endif
    </nav>

    <div class="sidebar-header">Operations &amp; Growth</div>
    <nav class="nav flex-column">
        @if (feature_enabled('staff'))
        <a class="nav-link {{ request()->routeIs('owner.staff.*') ? 'active' : '' }}" href="{{ route('owner.staff.index') }}">
            <i class="bi bi-person-badge"></i> Staff &amp; Attendance
        </a>
        @endif
        @if (feature_enabled('leads'))
        <a class="nav-link {{ request()->routeIs('owner.leads.*') ? 'active' : '' }}" href="{{ route('owner.leads.index') }}">
            <i class="bi bi-funnel"></i> Leads CRM
        </a>
        @endif
        <a class="nav-link {{ request()->routeIs('owner.analytics.*') ? 'active' : '' }}" href="{{ route('owner.analytics.index') }}">
            <i class="bi bi-graph-up-arrow"></i> Analytics &amp; Reports
        </a>
        <a class="nav-link {{ request()->routeIs('owner.communications.*') ? 'active' : '' }}" href="{{ route('owner.communications.index') }}">
            <i class="bi bi-envelope"></i> Email Alerts (SMTP)
        </a>
    </nav>

    <div class="sidebar-header">Wallet &amp; Business</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('owner.wallet.*') ? 'active' : '' }}" href="{{ route('owner.wallet.index') }}">
            <i class="bi bi-wallet2"></i> Payout Wallet
        </a>
        <a class="nav-link {{ request()->routeIs('owner.profile.*') ? 'active' : '' }}" href="{{ route('owner.profile.edit') }}">
            <i class="bi bi-shop"></i> Business Profile
        </a>
        <a class="nav-link {{ request()->routeIs('owner.policies.*') ? 'active' : '' }}" href="{{ route('owner.policies.edit') }}">
            <i class="bi bi-file-earmark-text"></i> Venue Policies
        </a>
    </nav>
@else
    <div class="sidebar-header">Player Panel</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}" href="{{ route('customer.dashboard') }}">
            <i class="bi bi-grid"></i> Overview
        </a>
        <a class="nav-link {{ request()->routeIs('customer.bookings.*') ? 'active' : '' }}" href="{{ route('customer.bookings.index') }}">
            <i class="bi bi-calendar2-check"></i> My Bookings
        </a>
        <a class="nav-link {{ request()->routeIs('customer.favourites.*') ? 'active' : '' }}" href="{{ route('customer.favourites.index') }}">
            <i class="bi bi-heart"></i> Saved Turfs
        </a>
        <a class="nav-link {{ request()->routeIs('customer.reviews.*') ? 'active' : '' }}" href="{{ route('customer.reviews.index') }}">
            <i class="bi bi-star"></i> Reviews &amp; Ratings
        </a>
        <a class="nav-link {{ request()->routeIs('customer.support.*') ? 'active' : '' }}" href="{{ route('customer.support.index') }}">
            <i class="bi bi-headset"></i> Support Tickets
        </a>
        <a class="nav-link {{ request()->routeIs('customer.profile.*') ? 'active' : '' }}" href="{{ route('customer.profile.edit') }}">
            <i class="bi bi-person"></i> Player Profile
        </a>
    </nav>

    <div class="sidebar-header">Discover</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('turfs.*') ? 'active' : '' }}" href="{{ route('turfs.index') }}">
            <i class="bi bi-search"></i> Explore Turfs
        </a>
        <a class="nav-link" href="{{ route('home') }}">
            <i class="bi bi-globe"></i> Public Home
        </a>
    </nav>
@endif

@unless ($user->isCustomer())
    <div class="sidebar-header">Account</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
            <i class="bi bi-person-circle"></i> Login Profile
        </a>
    </nav>
@endunless
