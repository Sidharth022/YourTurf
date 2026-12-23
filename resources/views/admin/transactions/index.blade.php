@extends('layouts.dashboard')

@section('title', 'Booking Refunds & Payment Ledger')

@section('content')
    <div class="mb-4">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Refunds &amp; Ledger</li></ol></nav>
        <h1 class="h3 mb-0">Booking Refunds &amp; Platform Payment Ledger</h1>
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
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Booking Payments</div><div class="kpi-value">{{ format_currency($summary['booking_paid_total'] ?? 0) }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Commission Earned</div><div class="kpi-value text-success">{{ format_currency($summary['commission_earned'] ?? 0) }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Refunds Settled</div><div class="kpi-value">{{ format_currency($summary['refunds_processed_total'] ?? 0) }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Pending / Failed Refunds</div><div class="kpi-value {{ ($summary['failed_refunds_count'] ?? 0) > 0 ? 'text-danger' : '' }}">{{ $summary['failed_refunds_count'] ?? 0 }}</div></div></div>
    </div>

    <!-- Booking Gateway Refunds & Failed Refund Retry Table -->
    <div id="bookingRefundsLedger" class="card mb-4">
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

    <div class="card p-3 mb-3">
        <form action="{{ route('admin.transactions.index') }}" method="GET" class="row g-2">
            <div class="col-md-6"><input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search booking ref, transaction ID or owner..."></div>
            <div class="col-md-4">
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
        <div class="card-header"><i class="bi bi-credit-card text-success me-2"></i>Recent Booking Payment Records</div>
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Booking</th>
                        <th>Owner</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Commission</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookingPayments as $bp)
                        <tr>
                            <td class="fw-bold">{{ $bp->reference }}</td>
                            <td>{{ $bp->booking?->booking_reference ?? '—' }}</td>
                            <td>{{ $bp->booking?->owner?->business_name ?? '—' }}</td>
                            <td class="small">{{ ucwords(str_replace('_', ' ', (string) $bp->method)) }}</td>
                            <td class="fw-semibold">{{ format_currency($bp->amount) }}</td>
                            <td class="small text-success">{{ format_currency($bp->platform_commission) }}</td>
                            <td>
                                <span class="badge {{ $bp->status === 'paid' ? 'badge-paid' : ($bp->status === 'pending' ? 'badge-pending' : 'badge-cancelled') }}">
                                    {{ ucfirst($bp->status) }}
                                </span>
                            </td>
                            <td class="small text-muted">{{ ($bp->paid_at ?? $bp->created_at)?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No booking payments recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookingPayments->hasPages())
            <div class="card-footer bg-white">{{ $bookingPayments->links() }}</div>
        @endif
    </div>
@endsection
