@extends('layouts.dashboard')

@section('title', 'Owner Dashboard')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item active">Owner Overview</li></ol></nav>
            <h1 class="h3 mb-0">{{ $owner->business_name }}</h1>
            <p class="small text-muted mb-0">
                Tenant Slug: <code>{{ $owner->slug }}</code> &bull;
                Plan: <strong class="text-success">{{ $plan?->name ?? 'No Active Subscription' }}</strong>
                @if ($subscription?->ends_at)
                    &bull; Valid until {{ $subscription->ends_at->format('d M Y') }}
                @endif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('owner.bookings.create') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-plus-circle me-1"></i>Walk-in Booking
            </a>
            <a href="{{ route('owner.turfs.wizard.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-magic me-1"></i>Add Turf (Wizard)
            </a>
            <a href="{{ route('owner.subscription.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-up-circle me-1"></i>Upgrade / Billing
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-4 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Registered Turfs</div>
                        <div class="kpi-value">{{ $quotas['turfs']['used'] }}</div>
                        <small class="text-muted">{{ $stats['approved_turfs'] }} approved &bull; {{ $stats['pending_turfs'] }} pending</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-grid-1x2"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-4 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Grounds &amp; Courts</div>
                        <div class="kpi-value">{{ $quotas['grounds']['used'] }}</div>
                        <small class="text-success">{{ $stats['active_grounds'] }} active courts</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-aspect-ratio"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-4 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Staff Accounts</div>
                        <div class="kpi-value">{{ $quotas['staff']['used'] }}</div>
                        <small class="text-muted">{{ $stats['active_staff'] }} active shifts</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-person-badge"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-12 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Bookings &amp; Revenue</div>
                        <div class="kpi-value">{{ $stats['today_bookings'] ?? 0 }} <span class="fs-6 fw-normal text-muted">today</span></div>
                        <small class="text-success">{{ format_currency($stats['booking_revenue'] ?? 0) }} collected</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-calendar2-check"></i></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Plan Quota Usage & Module Access -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-speedometer text-success me-2"></i>SaaS Plan Resource Quotas</span>
                    <a href="{{ route('owner.subscription.index') }}" class="small fw-semibold">Manage Plan &rarr;</a>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ($quotas as $key => $q)
                            <div class="col-md-6">
                                <div class="quota-bar p-3 bg-light rounded-3 border">
                                    <div class="quota-label">
                                        <span class="fw-semibold">{{ $q['label'] }}</span>
                                        <strong>{{ $q['used'] }} / {{ $q['limit_label'] }}</strong>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar {{ $q['percent'] >= 90 ? 'bg-danger' : 'bg-success' }}" style="width: {{ $q['percent'] }}%;"></div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex flex-wrap gap-2">
                        <a href="{{ route('owner.turfs.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-grid-1x2 me-1"></i>My Turfs</a>
                        <a href="{{ route('owner.staff.index') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-person-plus me-1"></i>Staff &amp; Attendance</a>
                        <a href="{{ route('owner.communications.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-envelope-check me-1"></i>SMTP &amp; Alerts</a>
                        @if (plan_allows('services_enabled', $owner))
                            <a href="{{ route('owner.services.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-layers me-1"></i>Services</a>
                        @endif
                        @if (plan_allows('custom_forms_enabled', $owner))
                            <a href="{{ route('owner.forms.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-ui-checks-grid me-1"></i>Form Builder</a>
                        @endif
                        @if (plan_allows('leads_enabled', $owner))
                            <a href="{{ route('owner.leads.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-funnel me-1"></i>Leads CRM</a>
                        @endif
                        @if (plan_allows('analytics_enabled', $owner))
                            <a href="{{ route('owner.analytics.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-graph-up-arrow me-1"></i>Analytics</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-shield-check text-success me-2"></i>Unlocked Plan Modules</div>
                <div class="card-body small d-grid gap-2">
                    @php
                        $modules = [
                            ['label' => 'Turf Setup Wizard & 24h Slots', 'enabled' => true, 'tier' => 'Base ₹499'],
                            ['label' => 'Staff & Attendance Log', 'enabled' => true, 'tier' => 'Base ₹499'],
                            ['label' => 'Services Module', 'enabled' => plan_allows('services_enabled', $owner), 'tier' => 'Growth ₹999'],
                            ['label' => 'Dynamic Booking Form Builder', 'enabled' => plan_allows('custom_forms_enabled', $owner), 'tier' => 'Growth ₹999'],
                            ['label' => 'Promo Coupons', 'enabled' => plan_allows('coupons_enabled', $owner), 'tier' => 'Growth ₹999'],
                            ['label' => '5-Stage Leads CRM Pipeline', 'enabled' => plan_allows('leads_enabled', $owner), 'tier' => 'Pro ₹1,999'],
                            ['label' => 'Analytics & CSV Reports', 'enabled' => plan_allows('analytics_enabled', $owner), 'tier' => 'Pro ₹1,999'],
                            ['label' => 'WhatsApp Cloud API', 'enabled' => plan_allows('whatsapp_enabled', $owner), 'tier' => 'Pro ₹1,999'],
                        ];
                    @endphp
                    @foreach ($modules as $mod)
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <span>
                                <i class="bi {{ $mod['enabled'] ? 'bi-check-circle-fill text-success' : 'bi-lock-fill text-muted' }} me-2"></i>
                                {{ $mod['label'] }}
                            </span>
                            <span class="badge {{ $mod['enabled'] ? 'bg-success bg-opacity-10 text-success' : 'bg-light text-muted border' }}">
                                {{ $mod['enabled'] ? 'Active' : $mod['tier'] }}
                            </span>
                        </div>
                    @endforeach

                    @if (! plan_allows('leads_enabled', $owner))
                        <a href="{{ route('owner.subscription.index') }}" class="btn btn-success btn-sm mt-2">
                            <i class="bi bi-rocket-takeoff me-1"></i>Unlock All Modules (Pro Scale ₹1,999)
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Turfs & Recent Leads/Form Submissions -->
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-grid-1x2 text-success me-2"></i>My Turfs</span>
                    <a href="{{ route('owner.turfs.index') }}" class="small fw-semibold">Manage All &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-turfsaas mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Turf Venue</th>
                                <th>Grounds</th>
                                <th>Services</th>
                                <th>30-Min Base</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentTurfs as $turf)
                                <tr>
                                    <td>
                                        <div class="fw-bold">{{ $turf->name }}</div>
                                        <small class="text-muted">{{ $turf->city ?: 'City not set' }}</small>
                                    </td>
                                    <td>{{ $turf->grounds_count }}</td>
                                    <td>{{ $turf->services_count }}</td>
                                    <td>₹{{ number_format((float) $turf->base_rate_30min, 0) }}</td>
                                    <td>
                                        <span class="badge badge-{{ $turf->status === 'approved' ? 'approved' : ($turf->status === 'draft' ? 'draft' : ($turf->status === 'pending' ? 'pending' : 'cancelled')) }}">
                                            {{ ucfirst($turf->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('owner.turfs.show', $turf) }}" class="btn btn-sm btn-outline-primary">Manage</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        No turfs registered yet. <a href="{{ route('owner.turfs.wizard.create') }}">Launch 6-Step Setup Wizard</a>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-funnel text-success me-2"></i>Pipeline &amp; Form Activity</span>
                    <span class="badge bg-info text-dark">Booking Module Next</span>
                </div>
                <div class="card-body small">
                    @if (plan_allows('leads_enabled', $owner))
                        <div class="d-flex justify-content-between align-items-center p-2 bg-light rounded mb-3">
                            <span>Open Lead Value ({{ $stats['open_leads'] }} leads)</span>
                            <strong class="text-success">{{ format_currency($stats['pipeline_value']) }}</strong>
                        </div>
                    @endif

                    <h6 class="fw-bold small text-uppercase text-muted mb-2">Recent Form Enquiries</h6>
                    @forelse ($recentSubmissions as $sub)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <div class="fw-semibold">{{ $sub->submitter_name }}</div>
                                <span class="text-muted">{{ $sub->customForm?->name ?? 'Form' }}</span>
                            </div>
                            <span class="badge badge-{{ $sub->status === 'new' ? 'new' : 'completed' }}">{{ ucfirst($sub->status) }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-3">No form submissions recorded yet.</p>
                    @endforelse

                    <div class="alert alert-light border mt-3 mb-0 small">
                        <i class="bi bi-calendar2-check text-success me-1"></i>
                        <strong>Booking Module Pending:</strong> Slot Bookings, Calendar &amp; Offline Booking Payment Ledger will attach here next.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
