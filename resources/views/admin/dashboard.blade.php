@extends('layouts.dashboard')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item active">Platform Overview</li></ol></nav>
            <h1 class="h3 mb-0">Admin Dashboard</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.plans.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-box-seam me-1"></i>Manage Plans</a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-people me-1"></i>Users</a>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-gear me-1"></i>Settings</a>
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
                        <small class="text-muted">All roles</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-people"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-4 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Turf Owners</div>
                        <div class="kpi-value">{{ $stats['total_owners'] }}</div>
                        <small class="text-warning fw-semibold">{{ $stats['pending_owners'] }} pending payment</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-shop"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-4 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Customers (Free)</div>
                        <div class="kpi-value">{{ $stats['total_customers'] }}</div>
                        <small class="text-success">₹0 signup</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-person-badge"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-12 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Subscription Revenue</div>
                        <div class="kpi-value">{{ format_currency($stats['total_revenue']) }}</div>
                        <small class="text-success">This month: {{ format_currency($stats['monthly_revenue']) }}</small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-currency-rupee"></i></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Plans Breakdown & Recent Transactions -->
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-box-seam text-success me-2"></i>Owner Plans Breakdown</span>
                    <a href="{{ route('admin.plans.index') }}" class="small fw-semibold">Edit Plans &rarr;</a>
                </div>
                <div class="card-body d-grid gap-3">
                    @forelse ($plans as $plan)
                        <div class="border rounded-3 p-3 bg-light">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <div>
                                    <span class="fw-bold">{{ $plan->name }}</span>
                                    <span class="badge bg-success ms-1">₹{{ number_format((float) $plan->monthly_price, 0) }}/mo</span>
                                </div>
                                <span class="badge bg-dark">{{ $plan->subscriptions_count }} active</span>
                            </div>
                            <div class="small text-muted mb-2">{{ $plan->tagline }}</div>
                            <div class="d-flex flex-wrap gap-1 small">
                                <span class="badge bg-white text-dark border">Base: ₹{{ number_format((float) $plan->base_registration_price, 0) }}</span>
                                @if ($plan->services_enabled)
                                    <span class="badge bg-primary">+Services: ₹{{ number_format((float) $plan->services_addon_price, 0) }}</span>
                                @endif
                                @if ($plan->analytics_enabled || $plan->leads_enabled)
                                    <span class="badge bg-warning text-dark">+Analytics &amp; Leads: ₹{{ number_format((float) $plan->analytics_leads_addon_price, 0) }}</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No plans configured yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-receipt text-success me-2"></i>Recent Subscription Transactions</span>
                    <a href="{{ route('admin.transactions.index') }}" class="small fw-semibold">All Invoices &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-turfsaas mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Owner</th>
                                <th>Plan</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentPayments as $payment)
                                <tr>
                                    <td class="fw-semibold text-nowrap">
                                        <a href="{{ route('admin.transactions.receipt', $payment) }}">{{ $payment->invoice_number }}</a>
                                    </td>
                                    <td>{{ $payment->owner?->business_name ?? '—' }}</td>
                                    <td>{{ $payment->plan?->name ?? '—' }}</td>
                                    <td class="fw-semibold">{{ format_currency($payment->total_amount) }}</td>
                                    <td>
                                        <span class="badge {{ $payment->status === 'paid' ? 'badge-paid' : ($payment->status === 'pending' ? 'badge-pending' : 'badge-cancelled') }}">
                                            {{ ucfirst($payment->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No payments recorded yet.</td></tr>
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
