@extends('layouts.dashboard')

@section('title', 'SaaS Plans & Pricing')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Plans &amp; Pricing</li></ol></nav>
            <h1 class="h3 mb-0">SaaS Owner Plans &amp; Module Pricing</h1>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.settings.index') }}#pricing" class="btn btn-outline-dark btn-sm"><i class="bi bi-sliders me-1"></i>Module Fees</a>
            <a href="{{ route('admin.plans.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Create Plan</a>
        </div>
    </div>

    <!-- Module Pricing Breakdown Summary -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Customer Registration</div>
                <div class="kpi-value text-success">FREE (₹{{ number_format($modulePricing['customer_fee'], 0) }})</div>
                <small class="text-muted">Zero fee for players</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Owner Registration Base</div>
                <div class="kpi-value">₹{{ number_format($modulePricing['owner_base'], 0) }}</div>
                <small class="text-muted">Paid turf owner onboarding</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Services Module Add-on</div>
                <div class="kpi-value">+₹{{ number_format($modulePricing['services_addon'], 0) }}</div>
                <small class="text-muted">Packages &amp; custom forms</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Analytics &amp; Leads Add-on</div>
                <div class="kpi-value">+₹{{ number_format($modulePricing['analytics_leads_addon'], 0) }}</div>
                <small class="text-muted">Revenue reports &amp; Lead CRM</small>
            </div>
        </div>
    </div>

    <!-- Plan Preview Cards -->
    <div class="row g-4 mb-4">
        @foreach ($plans as $plan)
            <div class="col-lg-4">
                <div class="card h-100 p-4 {{ $plan->is_popular ? 'border-success border-2 shadow' : '' }}">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="mb-0">{{ $plan->name }}</h5>
                            <small class="text-muted">{{ $plan->tagline }}</small>
                        </div>
                        @if ($plan->is_popular)
                            <span class="badge bg-success">Recommended</span>
                        @endif
                    </div>

                    <div class="my-3">
                        <span class="fs-2 fw-bold text-success">₹{{ number_format((float) $plan->monthly_price, 0) }}</span>
                        <span class="text-muted small">/ month &bull; ₹{{ number_format((float) $plan->yearly_price, 0) }}/yr</span>
                    </div>

                    <div class="d-flex flex-wrap gap-1 mb-3 small">
                        <span class="badge bg-light text-dark border">Turfs: {{ $plan->formatLimit($plan->max_turfs) }}</span>
                        <span class="badge bg-light text-dark border">Grounds: {{ $plan->formatLimit($plan->max_grounds) }}</span>
                        <span class="badge bg-light text-dark border">Staff: {{ $plan->formatLimit($plan->max_staff) }}</span>
                        <span class="badge bg-light text-dark border">Services: {{ $plan->formatLimit($plan->max_services) }}</span>
                    </div>

                    <ul class="list-unstyled small d-grid gap-2 mb-4">
                        @foreach ($plan->highlights ?? [] as $line)
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>{{ $line }}</li>
                        @endforeach
                    </ul>

                    <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                        <span class="small text-muted">{{ $plan->subscriptions_count }} active owner(s)</span>
                        <a href="{{ route('admin.plans.edit', $plan) }}" class="btn btn-outline-primary btn-sm">Edit Plan</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Plans Management Table -->
    <div class="card">
        <div class="card-header">All Plans (CRUD Table)</div>
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th>Price Breakdown (Base + Srv + Analytics)</th>
                        <th>Monthly / Yearly</th>
                        <th>Limits (T / G / St / Srv)</th>
                        <th>Modules Enabled</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($plans as $plan)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $plan->name }}</div>
                                <small class="text-muted">{{ $plan->slug }}</small>
                            </td>
                            <td class="small">
                                ₹{{ number_format((float) $plan->base_registration_price, 0) }}
                                + ₹{{ number_format((float) $plan->services_addon_price, 0) }}
                                + ₹{{ number_format((float) $plan->analytics_leads_addon_price, 0) }}
                            </td>
                            <td>
                                <strong>₹{{ number_format((float) $plan->monthly_price, 0) }}</strong>
                                <div class="small text-muted">₹{{ number_format((float) $plan->yearly_price, 0) }}/yr</div>
                            </td>
                            <td class="small">
                                {{ $plan->formatLimit($plan->max_turfs) }} /
                                {{ $plan->formatLimit($plan->max_grounds) }} /
                                {{ $plan->formatLimit($plan->max_staff) }} /
                                {{ $plan->formatLimit($plan->max_services) }}
                            </td>
                            <td class="small">
                                <span class="badge {{ $plan->services_enabled ? 'bg-primary' : 'bg-light text-muted border' }}">Services</span>
                                <span class="badge {{ $plan->analytics_enabled ? 'bg-warning text-dark' : 'bg-light text-muted border' }}">Analytics</span>
                                <span class="badge {{ $plan->leads_enabled ? 'bg-info text-dark' : 'bg-light text-muted border' }}">Leads</span>
                                <span class="badge {{ $plan->coupons_enabled ? 'bg-success' : 'bg-light text-muted border' }}">Coupons</span>
                            </td>
                            <td>
                                <span class="badge {{ $plan->is_active ? 'badge-active' : 'badge-draft' }}">
                                    {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if ($plan->razorpay_monthly_plan_id || $plan->razorpay_yearly_plan_id)
                                    <div class="text-success mt-1" style="font-size: 0.72rem;" title="{{ $plan->razorpay_monthly_plan_id }}">
                                        <i class="bi bi-arrow-repeat"></i> Razorpay Synced
                                    </div>
                                @else
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">Not synced yet</div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-1 flex-wrap">
                                    <a href="{{ route('admin.plans.edit', $plan) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form action="{{ route('admin.plans.sync-razorpay', $plan) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Sync Monthly &amp; Yearly Auto-Renew Plans to Razorpay">
                                            <i class="bi bi-arrow-repeat"></i> Sync RZP
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.plans.toggle', $plan) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            {{ $plan->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.plans.destroy', $plan) }}" method="POST" class="d-inline" onsubmit="return confirm('Archive plan {{ $plan->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No plans found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
