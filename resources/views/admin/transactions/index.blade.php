@extends('layouts.dashboard')

@section('title', 'Subscription Transactions')

@section('content')
    <div class="mb-4">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Transactions</li></ol></nav>
        <h1 class="h3 mb-0">Platform Subscription Invoices &amp; Payments</h1>
    </div>

    @if (($summary['failed_refunds_count'] ?? 0) > 0)
        <div class="alert alert-danger d-flex justify-content-between align-items-center mb-4">
            <div>
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <strong>{{ $summary['failed_refunds_count'] }} Customer Booking Refund(s)</strong> require attention or retry below.
            </div>
            <a href="#bookingRefundsLedger" class="btn btn-sm btn-danger">Review Refunds</a>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Total Paid</div><div class="kpi-value">{{ format_currency($summary['total_paid']) }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Pending Payment</div><div class="kpi-value">{{ format_currency($summary['pending_amount']) }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Paid Invoices</div><div class="kpi-value">{{ $summary['paid_count'] }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Pending / Failed Refunds</div><div class="kpi-value {{ ($summary['failed_refunds_count'] ?? 0) > 0 ? 'text-danger' : '' }}">{{ $summary['failed_refunds_count'] ?? 0 }}</div></div></div>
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

    <!-- Booking Gateway Refunds & Failed Refund Retry Table -->
    <div id="bookingRefundsLedger" class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-arrow-counterclockwise text-danger me-2"></i>Customer Booking Refunds &amp; Retries</span>
            <small class="text-muted">Failed refunds are auto-retried every 5 minutes and can be retried manually here.</small>
        </div>
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Refund Ref</th>
                        <th>Booking</th>
                        <th>Venue / Owner</th>
                        <th>Customer</th>
                        <th>Payment ID</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($refunds ?? [] as $ref)
                        <tr>
                            <td class="fw-bold">{{ $ref->refund_reference }}</td>
                            <td>{{ $ref->booking?->booking_reference ?? '—' }}</td>
                            <td>{{ $ref->owner?->business_name ?? '—' }}</td>
                            <td class="small">{{ $ref->user?->name ?? 'Guest' }}<div class="text-muted">{{ $ref->user?->email }}</div></td>
                            <td class="small"><code>{{ $ref->gateway_payment_id ?: 'Offline' }}</code></td>
                            <td class="fw-semibold">{{ format_currency($ref->amount) }}</td>
                            <td>
                                <span class="badge {{ $ref->status === 'processed' || $ref->status === 'manual' ? 'badge-paid' : ($ref->status === 'pending' ? 'badge-pending' : 'badge-cancelled') }}">
                                    {{ ucfirst($ref->status) }}
                                </span>
                                @if ($ref->status === 'failed' && data_get($ref->meta, 'error'))
                                    <div class="text-danger" style="font-size:0.72rem;">{{ \Illuminate\Support\Str::limit(data_get($ref->meta, 'error'), 60) }}</div>
                                @endif
                            </td>
                            <td>
                                @if (in_array($ref->status, ['failed', 'pending'], true) && ! empty($ref->gateway_payment_id))
                                    <form action="{{ route('admin.transactions.retry-refund', $ref) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Retry Refund</button>
                                    </form>
                                @else
                                    <span class="small text-muted">{{ $ref->gateway_refund_id ?: 'Settled' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No booking refunds recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
