@extends('layouts.dashboard')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item active">Platform Overview</li></ol></nav>
            <h1 class="h3 mb-0">Admin Dashboard</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.payouts.index') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-wallet2 me-1"></i>Payouts ({{ $stats['pending_payouts_count'] ?? 0 }})
            </a>
            <a href="{{ route('admin.turfs.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-building-check me-1"></i>Turfs ({{ $stats['approved_turfs'] }})</a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-people me-1"></i>Users</a>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-gear me-1"></i>Commission Settings</a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-4 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Total Users</div>
                        <div class="kpi-value">{{ $stats['total_users'] }}</div>
                        <small class="text-muted">{{ $stats['total_owners'] }} owners &bull; {{ $stats['total_customers'] }} players</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-people"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-4 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Registered Turfs</div>
                        <div class="kpi-value">{{ $stats['approved_turfs'] }}</div>
                        <small class="text-warning fw-semibold">{{ $stats['pending_turfs'] }} pending review</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-building-check"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-4 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Booking Volume</div>
                        <div class="kpi-value">{{ format_currency($stats['booking_gmv']) }}</div>
                        <small class="text-muted">{{ $stats['total_bookings'] }} bookings processed</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-calendar2-check"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-12 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Commission Earned</div>
                        <div class="kpi-value">{{ format_currency($stats['commission_earned'] ?? 0) }}</div>
                        <small class="text-success">Fee Rate: {{ rtrim(rtrim(number_format((float) ($stats['commission_percent'] ?? 4), 2, '.', ''), '0'), '.') }}% &bull; Pending Payouts: {{ format_currency($stats['pending_payouts_amount'] ?? 0) }}</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-currency-rupee"></i></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Single-Commission Economics & Recent Bookings -->
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-percent text-success me-2"></i>Commission &amp; Fee Model</span>
                    <a href="{{ route('admin.settings.index') }}" class="small fw-semibold">Edit Rates &rarr;</a>
                </div>
                <div class="card-body d-grid gap-3">
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold">Owner &amp; Player Onboarding</span>
                            <span class="badge bg-success">₹0/mo &bull; Owner Verify ₹{{ number_format((float) ($stats['owner_signup_fee'] ?? 49), 0) }}</span>
                        </div>
                        <p class="small text-muted mb-0">Players join free (₹0). Owners pay a one-time ₹{{ number_format((float) ($stats['owner_signup_fee'] ?? 49), 0) }} anti-spam verification fee — zero monthly subscriptions, all tools unlocked.</p>
                    </div>
                    <div class="row g-2 small">
                        <div class="col-6">
                            <div class="border rounded-3 p-2 bg-white h-100">
                                <div class="text-muted">Online Commission</div>
                                <div class="fw-bold fs-5 text-success">{{ rtrim(rtrim(number_format((float) ($stats['commission_percent'] ?? 4), 2, '.', ''), '0'), '.') }}%</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded-3 p-2 bg-white h-100">
                                <div class="text-muted">Gateway Fee</div>
                                <div class="fw-bold fs-5">{{ rtrim(rtrim(number_format((float) ($stats['convenience_percent'] ?? 2.5), 2, '.', ''), '0'), '.') }}% <small class="text-muted fw-normal">(min ₹{{ number_format((float) ($stats['min_convenience_fee'] ?? 25), 0) }})</small></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded-3 p-2 bg-white h-100">
                                <div class="text-muted">On-Arrival Min Token</div>
                                <div class="fw-bold fs-5">{{ (int) ($stats['min_on_arrival_percent'] ?? 20) }}%</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded-3 p-2 bg-white h-100">
                                <div class="text-muted">Convenience Fees</div>
                                <div class="fw-bold fs-5">{{ format_currency($stats['convenience_fees'] ?? 0) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-calendar2-check text-success me-2"></i>Recent Bookings &amp; Splits</span>
                    <a href="{{ route('admin.transactions.index') }}" class="small fw-semibold">Refunds &amp; Ledger &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-turfsaas mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Ref</th>
                                <th>Venue / Owner</th>
                                <th>Total</th>
                                <th>Commission</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentBookings as $bk)
                                <tr>
                                    <td class="fw-semibold text-nowrap">{{ $bk->booking_reference }}</td>
                                    <td>
                                        <div>{{ $bk->turf?->name ?? '—' }}</div>
                                        <small class="text-muted">{{ $bk->owner?->business_name ?? '' }}</small>
                                    </td>
                                    <td class="fw-semibold">{{ format_currency($bk->total_amount) }}</td>
                                    <td class="small text-success">{{ format_currency($bk->platform_commission) }}</td>
                                    <td>
                                        <span class="badge {{ $bk->status === 'confirmed' || $bk->status === 'completed' ? 'badge-paid' : ($bk->status === 'pending' ? 'badge-pending' : 'badge-cancelled') }}">
                                            {{ ucfirst($bk->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No bookings recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity Logs -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history text-success me-2"></i>Recent Platform Activity</span>
            <a href="{{ route('admin.activity-logs.index') }}" class="small fw-semibold">Full Audit Log &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>User</th>
                        <th>Description</th>
                        <th>IP</th>
                        <th>When</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentLogs as $log)
                        <tr>
                            <td><span class="badge bg-secondary">{{ $log->action }}</span></td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td class="small">{{ $log->description }}</td>
                            <td class="small text-muted">{{ $log->ip_address }}</td>
                            <td class="small text-muted">{{ $log->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No activity recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
