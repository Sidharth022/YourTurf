@extends('layouts.dashboard')

@section('title', 'Subscription Transactions')

@section('content')
    <div class="mb-4">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Transactions</li></ol></nav>
        <h1 class="h3 mb-0">Platform Subscription Invoices &amp; Payments</h1>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Total Paid</div><div class="kpi-value">{{ format_currency($summary['total_paid']) }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Pending Payment</div><div class="kpi-value">{{ format_currency($summary['pending_amount']) }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Paid Invoices</div><div class="kpi-value">{{ $summary['paid_count'] }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Failed / Cancelled</div><div class="kpi-value">{{ $summary['failed_count'] }}</div></div></div>
    </div>

    <div class="card p-3 mb-4">
        <form action="{{ route('admin.transactions.index') }}" method="GET" class="row g-2">
            <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search invoice, TXN ID or owner..."></div>
            <div class="col-md-3">
                <select name="plan_id" class="form-select form-select-sm">
                    <option value="all">All Plans</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}" {{ (string) request('plan_id') === (string) $plan->id ? 'selected' : '' }}>{{ $plan->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="all">All Statuses</option>
                    @foreach (['paid', 'pending', 'failed', 'refunded'] as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('admin.transactions.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Owner</th>
                        <th>Plan</th>
                        <th>Type</th>
                        <th>Total</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="fw-bold">{{ $payment->invoice_number }}</td>
                            <td>{{ $payment->owner?->business_name ?? '—' }}</td>
                            <td>{{ $payment->plan?->name ?? '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ ucfirst($payment->payment_type) }}</span></td>
                            <td class="fw-semibold">{{ format_currency($payment->total_amount) }}</td>
                            <td class="small">{{ $payment->payment_method }}</td>
                            <td>
                                <span class="badge {{ $payment->status === 'paid' ? 'badge-paid' : ($payment->status === 'pending' ? 'badge-pending' : 'badge-cancelled') }}">
                                    {{ ucfirst($payment->status) }}
                                </span>
                            </td>
                            <td class="small text-muted">{{ ($payment->paid_at ?? $payment->created_at)?->format('d M Y H:i') }}</td>
                            <td>
                                <a href="{{ route('admin.transactions.receipt', $payment) }}" class="btn btn-sm btn-outline-primary">View Receipt</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No subscription payments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="card-footer bg-white">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection
