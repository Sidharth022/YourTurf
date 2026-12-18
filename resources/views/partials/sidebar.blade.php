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
    </nav>

    <div class="sidebar-header">Pricing &amp; SaaS Billing</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('admin.plans.*') ? 'active' : '' }}" href="{{ route('admin.plans.index') }}">
            <i class="bi bi-box-seam"></i> Plans &amp; Pricing
        </a>
        <a class="nav-link {{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}" href="{{ route('admin.subscriptions.index') }}">
            <i class="bi bi-credit-card-2-front"></i> Owner Subscriptions
        </a>
        <a class="nav-link {{ request()->routeIs('admin.payment-gateway.*') ? 'active' : '' }}" href="{{ route('admin.payment-gateway.edit') }}">
            <i class="bi bi-bank"></i> Payment Gateway
        </a>
        <a class="nav-link {{ request()->routeIs('admin.transactions.*') ? 'active' : '' }}" href="{{ route('admin.transactions.index') }}">
            <i class="bi bi-receipt"></i> Transactions &amp; Invoices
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
        $activePlan = owner_active_plan($owner);
        $hasServices = plan_allows('services_enabled', $owner);
        $hasForms = plan_allows('custom_forms_enabled', $owner);
        $hasCoupons = plan_allows('coupons_enabled', $owner);
        $hasLeads = plan_allows('leads_enabled', $owner);
        $hasAnalytics = plan_allows('analytics_enabled', $owner);
    @endphp

    <div class="ts-tenant-card">
        <div class="tenant-name text-truncate">{{ $owner?->business_name ?? 'Owner Tenant' }}</div>
        <div class="d-flex justify-content-between align-items-center mt-1">
            <span class="tenant-plan d-inline-flex align-items-center gap-1">
                <i class="bi bi-patch-check{{ $activePlan ? '-fill text-success' : '' }}"></i>{{ $activePlan?->name ?? 'No active plan' }}
            </span>
            <a href="{{ route('owner.subscription.index') }}">Manage</a>
        </div>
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

    <div class="sidebar-header">Catalog &amp; Forms</div>
    <nav class="nav flex-column">
        <a class="nav-link justify-content-between {{ request()->routeIs('owner.services.*') ? 'active' : '' }}" href="{{ route('owner.services.index') }}">
            <span><i class="bi bi-layers me-2"></i>Services</span>
            @unless ($hasServices)
                <span class="badge bg-warning text-dark" style="font-size:0.65rem;">₹999+</span>
            @endunless
        </a>
        <a class="nav-link justify-content-between {{ request()->routeIs('owner.forms.index') ? 'active' : '' }}" href="{{ route('owner.forms.index') }}">
            <span><i class="bi bi-ui-checks-grid me-2"></i>Form Builder</span>
            @unless ($hasForms)
                <span class="badge bg-warning text-dark" style="font-size:0.65rem;">₹999+</span>
            @endunless
        </a>
        <a class="nav-link justify-content-between {{ request()->routeIs('owner.forms.submissions*') ? 'active' : '' }}" href="{{ route('owner.forms.submissions') }}">
            <span><i class="bi bi-inbox me-2"></i>Form Submissions</span>
            @unless ($hasForms)
                <span class="badge bg-warning text-dark" style="font-size:0.65rem;">₹999+</span>
            @endunless
        </a>
        <a class="nav-link justify-content-between {{ request()->routeIs('owner.coupons.*') ? 'active' : '' }}" href="{{ route('owner.coupons.index') }}">
            <span><i class="bi bi-tag me-2"></i>Promo Coupons</span>
            @unless ($hasCoupons)
                <span class="badge bg-warning text-dark" style="font-size:0.65rem;">₹999+</span>
            @endunless
        </a>
    </nav>

    <div class="sidebar-header">Operations &amp; Growth</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('owner.staff.*') ? 'active' : '' }}" href="{{ route('owner.staff.index') }}">
            <i class="bi bi-person-badge"></i> Staff &amp; Attendance
        </a>
        <a class="nav-link justify-content-between {{ request()->routeIs('owner.leads.*') ? 'active' : '' }}" href="{{ route('owner.leads.index') }}">
            <span><i class="bi bi-funnel me-2"></i>Leads CRM</span>
            @unless ($hasLeads)
                <span class="badge bg-dark" style="font-size:0.65rem;">Pro ₹1,999</span>
            @endunless
        </a>
        <a class="nav-link justify-content-between {{ request()->routeIs('owner.analytics.*') ? 'active' : '' }}" href="{{ route('owner.analytics.index') }}">
            <span><i class="bi bi-graph-up-arrow me-2"></i>Analytics &amp; Reports</span>
            @unless ($hasAnalytics)
                <span class="badge bg-dark" style="font-size:0.65rem;">Pro ₹1,999</span>
            @endunless
        </a>
        <a class="nav-link {{ request()->routeIs('owner.communications.*') ? 'active' : '' }}" href="{{ route('owner.communications.index') }}">
            <i class="bi bi-chat-dots"></i> Communications
        </a>
    </nav>

    <div class="sidebar-header">Billing &amp; Business</div>
    <nav class="nav flex-column">
        <a class="nav-link {{ request()->routeIs('owner.subscription.*') ? 'active' : '' }}" href="{{ route('owner.subscription.index') }}">
            <i class="bi bi-credit-card"></i> Subscription &amp; Invoices
        </a>
        <a class="nav-link {{ request()->routeIs('owner.profile.*') ? 'active' : '' }}" href="{{ route('owner.profile.edit') }}">
            <i class="bi bi-shop"></i> Business Profile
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
