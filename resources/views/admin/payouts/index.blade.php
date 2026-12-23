@extends('layouts.dashboard')

@section('title', 'Owner Payouts & Commission')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Owner Payouts</li></ol></nav>
            <h1 class="h3 mb-0">Owner Payouts &amp; Marketplace Ledger</h1>
        </div>
        <a href="{{ route('admin.transactions.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-receipt me-1"></i>Booking Refunds &amp; Ledger
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100 border-warning border-opacity-50">
                <div class="kpi-label">Pending Payout Queue</div>
                <div class="kpi-value text-warning">{{ format_currency($summary['pending_withdrawals_amount']) }}</div>
                <small class="text-muted">{{ $summary['pending_withdrawals_count'] }} request(s) awaiting UTR</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Total Settled to Owners</div>
                <div class="kpi-value text-success">{{ format_currency($summary['paid_withdrawals_amount']) }}</div>
                <small class="text-muted">Completed IMPS / UPI payouts</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Platform Commission</div>
                <div class="kpi-value text-primary">{{ format_currency($summary['commission_earned']) }}</div>
                <small class="text-muted">Convenience fees: {{ format_currency($summary['convenience_fees']) }}</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Owner Wallets Liability</div>
                <div class="kpi-value">{{ format_currency($summary['available_wallet_total']) }}</div>
                <small class="text-muted">Pending match hold: {{ format_currency($summary['pending_wallet_total']) }}</small>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="GET" class="d-flex gap-2 align-items-center">
                <select name="status" class="form-select form-select-sm" style="max-width:200px;" onchange="this.form.submit()">
                    <option value="all">All Statuses</option>
                    <option value="pending" @selected(request('status') === 'pending')>Pending Transfers</option>
                    <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                </select>
                <span class="small text-muted">Verify bank details &amp; mark transferred payouts with a bank UTR reference.</span>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Reference</th>
                        <th>Owner</th>
                        <th>Bank / PAN Details</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action / UTR</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($withdrawals as $w)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $w->withdrawal_reference }}</div>
                                <div class="text-muted" style="font-size:0.74rem;">{{ $w->created_at?->format('d M Y, h:i A') }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $w->owner?->business_name }}</div>
                                <div class="text-muted" style="font-size:0.74rem;">{{ $w->owner?->email }}</div>
                            </td>
                            <td>
                                <div>{{ data_get($w->bank_snapshot, 'holder', '—') }}</div>
                                <div class="text-muted" style="font-size:0.74rem;">
                                    A/C: {{ data_get($w->bank_snapshot, 'account_masked', '—') }} &bull; IFSC: {{ data_get($w->bank_snapshot, 'ifsc', '—') }} &bull; PAN: {{ data_get($w->bank_snapshot, 'pan', '—') }}
                                </div>
                            </td>
                            <td class="fw-bold">{{ format_currency($w->amount) }}</td>
                            <td>
                                @php $badge = match($w->status) { 'paid' => 'success', 'rejected' => 'danger', default => 'warning text-dark' }; @endphp
                                <span class="badge bg-{{ $badge }}">{{ strtoupper($w->status) }}</span>
                            </td>
                            <td style="min-width:290px;">
                                @if ($w->status === 'pending')
                                    <form method="POST" action="{{ route('admin.payouts.mark-paid', $w) }}" class="d-flex gap-1 mb-1">
                                        @csrf
                                        <input type="text" name="utr_number" class="form-control form-control-sm" placeholder="Enter Bank UTR / Ref" required>
                                        <button type="submit" class="btn btn-success btn-sm text-nowrap">Mark Paid</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.payouts.reject', $w) }}" class="d-flex gap-1">
                                        @csrf
                                        <input type="text" name="admin_notes" class="form-control form-control-sm" placeholder="Rejection reason" required>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                                    </form>
                                @elseif ($w->status === 'paid')
                                    <div>UTR: <code>{{ $w->utr_number }}</code></div>
                                    <div class="text-muted" style="font-size:0.72rem;">By {{ $w->processor?->name ?? 'Admin' }} on {{ $w->processed_at?->format('d M Y') }}</div>
                                @else
                                    <span class="text-danger">{{ $w->admin_notes }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No owner withdrawal requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($withdrawals->hasPages())
            <div class="card-footer">{{ $withdrawals->links() }}</div>
        @endif
    </div>
@endsection
