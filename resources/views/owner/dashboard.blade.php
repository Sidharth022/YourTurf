@extends('layouts.dashboard')

@section('title', 'Owner Dashboard')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item active">Owner Overview</li></ol></nav>
            <h1 class="h3 mb-0">{{ $owner->business_name }}</h1>
            <p class="small text-muted mb-0">
                Tenant Slug: <code>{{ $owner->slug }}</code> &bull;
                Partner Plan: <strong class="text-success">Free Forever ({{ rtrim(rtrim(number_format((float) $commissionRate, 2, '.', ''), '0'), '.') }}% online commission)</strong>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('owner.bookings.create') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-plus-circle me-1"></i>Walk-in Booking
            </a>
            <a href="{{ route('owner.turfs.wizard.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-magic me-1"></i>Add Turf (Wizard)
            </a>
            <a href="{{ route('owner.wallet.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-wallet2 me-1"></i>Wallet ({{ format_currency($stats['wallet_available'] ?? 0) }})
            </a>
        </div>
    </div>

    @php $completion = app(\App\Services\OwnerProfileCompletionService::class)->for($owner); @endphp
    @unless ($completion['complete'])
        <section id="profile-completion" class="card yt-completion-card mb-4" aria-labelledby="profileCompletionTitle">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <h2 id="profileCompletionTitle" class="h5 mb-1">Complete your profile</h2>
                        <p class="text-muted small mb-0">
                            Your profile is <strong class="text-dark">{{ $completion['percent'] }}% complete</strong>
                            &bull; {{ $completion['done_count'] }} of {{ $completion['total_count'] }} steps done.
                            A complete profile gets more bookings and faster payouts.
                        </p>
                    </div>
                    @if ($completion['next'])
                        <a href="{{ $completion['next']['url'] }}" class="btn btn-primary btn-sm">
                            Next: {{ $completion['next']['label'] }} <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    @endif
                </div>

                <div class="yt-completion-bar yt-completion-bar--lg mb-4" role="progressbar" aria-label="Profile completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $completion['percent'] }}">
                    <span style="width: {{ $completion['percent'] }}%"></span>
                </div>

                <ol class="yt-completion-steps">
                    @foreach ($completion['steps'] as $step)
                        <li class="yt-completion-step {{ $step['done'] ? 'is-done' : '' }}">
                            <span class="yt-completion-step__icon" aria-hidden="true">
                                <i class="bi {{ $step['done'] ? 'bi-check-lg' : 'bi-circle' }}"></i>
                            </span>
                            <span class="yt-completion-step__body">
                                <span class="yt-completion-step__label">
                                    {{ $step['label'] }}
                                    <span class="visually-hidden">— {{ $step['done'] ? 'done' : 'not done yet' }}</span>
                                </span>
                                @unless ($step['done'])
                                    <span class="yt-completion-step__hint">{{ $step['hint'] }}</span>
                                @endunless
                            </span>
                            <span class="yt-completion-step__meta">
                                @if ($step['done'])
                                    <span class="yt-completion-step__weight">+{{ $step['weight'] }}%</span>
                                @else
                                    <a href="{{ $step['url'] }}" class="btn btn-outline-success btn-sm">{{ $step['action'] }}</a>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endunless

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-4 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Registered Turfs</div>
                        <div class="kpi-value">{{ $stats['turfs_count'] }}</div>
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
                        <div class="kpi-value">{{ $stats['grounds_count'] }}</div>
                        <small class="text-success">{{ $stats['active_grounds'] }} active courts</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-aspect-ratio"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-4 col-6">
            <div class="card kpi-card h-100">
                @if (feature_enabled('staff'))
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Staff Accounts</div>
                        <div class="kpi-value">{{ $stats['staff_count'] }}</div>
                        <small class="text-muted">{{ $stats['active_staff'] }} active shifts</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-person-badge"></i></span>
                </div>
                @else
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">New Enquiries</div>
                        <div class="kpi-value">{{ $stats['new_enquiries'] }}</div>
                        <a href="{{ route('owner.enquiries.index') }}" class="small fw-semibold">View enquiries &rarr;</a>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-envelope-paper"></i></span>
                </div>
                @endif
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

    <!-- Workspace Tools & Payout Snapshot -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-speedometer text-success me-2"></i>Workspace Operations &amp; Payouts</span>
                    <a href="{{ route('owner.wallet.index') }}" class="small fw-semibold">Open Payout Wallet &rarr;</a>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="small text-muted">Available for Withdrawal</div>
                                <div class="h4 fw-bold text-success mb-1">{{ format_currency($stats['wallet_available'] ?? 0) }}</div>
                                <div class="small text-muted">Matured T+2 online earnings ready to transfer</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="small text-muted">Pending Settlement</div>
                                <div class="h4 fw-bold mb-1">{{ format_currency($stats['wallet_pending'] ?? 0) }}</div>
                                <div class="small text-muted">{{ rtrim(rtrim(number_format((float) $commissionRate, 2, '.', ''), '0'), '.') }}% single platform commission on online bookings</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex flex-wrap gap-2">
                        <a href="{{ route('owner.turfs.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-grid-1x2 me-1"></i>My Turfs</a>
                        @if (feature_enabled('staff'))
                        <a href="{{ route('owner.staff.index') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-person-plus me-1"></i>Staff &amp; Attendance</a>
                        @endif
                        <a href="{{ route('owner.communications.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-envelope-check me-1"></i>Email SMTP Alerts</a>
                        <a href="{{ route('owner.services.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-layers me-1"></i>Services</a>
                        @if (feature_enabled('coupons'))
                        <a href="{{ route('owner.coupons.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-tag me-1"></i>Promo Coupons</a>
                        @endif
                        @if (feature_enabled('leads'))
                        <a href="{{ route('owner.leads.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-funnel me-1"></i>Leads CRM</a>
                        @else
                        <a href="{{ route('owner.enquiries.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-envelope-paper me-1"></i>Venue Enquiries</a>
                        @endif
                        <a href="{{ route('owner.analytics.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-graph-up-arrow me-1"></i>Analytics</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-shield-check text-success me-2"></i>Included Platform Capabilities</div>
                <div class="card-body small d-grid gap-2">
                    @php
                        $modules = [
                            'Turf Setup Wizard & 24h Slots',
                            feature_enabled('staff') ? 'Unlimited Turfs, Grounds & Staff' : 'Unlimited Turfs & Grounds',
                            feature_enabled('coupons') ? 'Services & Promo Coupons' : 'Services & Paid Add-ons',
                            feature_enabled('leads') ? 'Venue Enquiries & 5-Stage Lead CRM' : 'Venue Enquiries Inbox',
                            'Analytics & CSV Reports',
                            'Email Booking Alerts (SMTP)',
                            'Payout Wallet & Bank Withdrawals',
                        ];
                    @endphp
                    @foreach ($modules as $label)
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <span><i class="bi bi-check-circle-fill text-success me-2"></i>{{ $label }}</span>
                            <span class="badge bg-success bg-opacity-10 text-success">Included</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Turfs & Recent Enquiries -->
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
                    @if (feature_enabled('leads'))
                    <span><i class="bi bi-funnel text-success me-2"></i>Leads &amp; Venue Enquiries</span>
                    @else
                    <span><i class="bi bi-envelope-paper text-success me-2"></i>Venue Enquiries</span>
                    @endif
                    <a href="{{ route('owner.enquiries.index') }}" class="small fw-semibold">All Enquiries &rarr;</a>
                </div>
                <div class="card-body small">
                    @if (feature_enabled('leads'))
                    <div class="d-flex justify-content-between align-items-center p-2 bg-light rounded mb-3">
                        <span>Open Lead Pipeline ({{ $stats['open_leads'] }} leads)</span>
                        <strong class="text-success">{{ format_currency($stats['pipeline_value']) }}</strong>
                    </div>
                    @endif

                    <h6 class="fw-bold small text-uppercase text-muted mb-2">Recent Venue Contact Enquiries</h6>
                    @forelse ($recentInquiries as $inq)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <div class="fw-semibold">{{ $inq->name }}</div>
                                <span class="text-muted">{{ $inq->turf?->name ?? 'Venue' }}</span>
                            </div>
                            <span class="badge badge-{{ $inq->status === 'new' ? 'new' : 'completed' }}">{{ ucfirst($inq->status) }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-3">No contact enquiries recorded yet.</p>
                    @endforelse

                    <div class="alert alert-light border mt-3 mb-0 small d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-calendar2-check text-success me-1"></i>Today's Bookings: <strong>{{ $stats['today_bookings'] }}</strong></span>
                        <a href="{{ route('owner.bookings.calendar') }}" class="fw-semibold">Calendar &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
