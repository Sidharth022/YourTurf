@extends('layouts.dashboard')

@section('title', 'Owner Subscriptions')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Owner Subscriptions</li></ol></nav>
            <h1 class="h3 mb-0">Owner Subscriptions</h1>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#assignSubModal">
            <i class="bi bi-plus-circle me-1"></i> Assign / Upgrade Plan
        </button>
    </div>

    <div class="card p-3 mb-4">
        <form action="{{ route('admin.subscriptions.index') }}" method="GET" class="row g-2">
            <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search business or email..."></div>
            <div class="col-md-3">
                <select name="plan_id" class="form-select form-select-sm">
                    <option value="all">All Plans</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}" {{ (string) request('plan_id') === (string) $plan->id ? 'selected' : '' }}>{{ $plan->name }} (₹{{ number_format((float) $plan->monthly_price, 0) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="all">All Statuses</option>
                    @foreach (['active', 'pending_payment', 'trialing', 'expired', 'cancelled'] as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Owner &amp; Business</th>
                        <th>Plan</th>
                        <th>Cycle</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Period</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subscriptions as $sub)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $sub->owner?->business_name ?? '—' }}</div>
                                <small class="text-muted">{{ $sub->owner?->user?->name }} ({{ $sub->owner?->email }})</small>
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $sub->plan?->name ?? '—' }}</span>
                                <div class="small text-muted">₹{{ number_format((float) ($sub->plan?->monthly_price ?? 0), 0) }}/mo</div>
                            </td>
                            <td>
                                {{ ucfirst($sub->billing_cycle) }}
                                @if ($sub->auto_renew)
                                    <div><span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">Auto-Renew</span></div>
                                @endif
                            </td>
                            <td class="fw-semibold">{{ format_currency($sub->amount_paid) }}</td>
                            <td>
                                @php
                                    $badgeClass = match($sub->status) {
                                        'active' => 'badge-active',
                                        'trialing' => 'badge-trialing',
                                        'pending_payment' => 'badge-pending',
                                        default => 'badge-cancelled',
                                    };
                                @endphp
                                <span class="badge {{ $badgeClass }}">{{ ucfirst(str_replace('_', ' ', $sub->status)) }}</span>
                            </td>
                            <td class="small">
                                {{ $sub->starts_at?->format('d M Y') ?? '—' }} &rarr; {{ $sub->ends_at?->format('d M Y') ?? '—' }}
                            </td>
                            <td>
                                @if (in_array($sub->status, ['active', 'trialing', 'pending_payment'], true))
                                    <form action="{{ route('admin.subscriptions.cancel', $sub) }}" method="POST" onsubmit="return confirm('Cancel this subscription?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                    </form>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No subscriptions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($subscriptions->hasPages())
            <div class="card-footer bg-white">{{ $subscriptions->links() }}</div>
        @endif
    </div>

    <!-- Assign / Upgrade Subscription Modal -->
    <div class="modal fade" id="assignSubModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Assign / Upgrade Owner Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('admin.subscriptions.store') }}" method="POST">
                    @csrf
                    <div class="modal-body small">
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Select Turf Owner *</label>
                            <select name="owner_id" class="form-select" required>
                                @foreach ($owners as $owner)
                                    <option value="{{ $owner->id }}">{{ $owner->business_name }} ({{ $owner->email }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Select Plan *</label>
                            <select name="plan_id" class="form-select" required>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }} — ₹{{ number_format((float) $plan->monthly_price, 0) }}/mo</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Billing Cycle</label>
                                <select name="billing_cycle" class="form-select">
                                    <option value="monthly" selected>Monthly</option>
                                    <option value="yearly">Yearly</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Status</label>
                                <select name="status" class="form-select">
                                    <option value="active" selected>Active</option>
                                    <option value="trialing">Trialing</option>
                                    <option value="pending_payment">Pending Payment</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Start Date *</label>
                            <input type="date" name="starts_at" value="{{ now()->toDateString() }}" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Admin Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Optional manual assignment notes..."></textarea>
                        </div>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" name="record_payment" value="1" id="recordManualPayment" checked>
                            <label class="form-check-label fw-semibold" for="recordManualPayment">Also log paid manual invoice in Transactions</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Assign Subscription</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
