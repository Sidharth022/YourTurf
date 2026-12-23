@extends('layouts.dashboard')

@section('title', 'Payout Wallet & Bank Settlements')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Payout Wallet</li></ol></nav>
            <h1 class="h3 mb-0">Payout Wallet &amp; Bank Settlements</h1>
            <p class="small text-muted mb-0">
                Online Razorpay payments settle cleanly here.
                A single <strong>{{ rtrim(rtrim(number_format((float) setting('platform_commission_percent', 4), 2), '0'), '.') }}% platform commission</strong> is deducted on online bookings before crediting your wallet (₹0 monthly fee).
            </p>
        </div>
        <a href="{{ route('owner.bookings.reports') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-bar-graph me-1"></i>Booking Reports
        </a>
    </div>

    <!-- 4 Wallet KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100 border-success border-opacity-50">
                <div class="kpi-label">Available to Withdraw</div>
                <div class="kpi-value text-success">{{ format_currency($availableBalance) }}</div>
                <small class="text-muted">Ready for bank payout (min ₹500)</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Pending Settlement Hold</div>
                <div class="kpi-value text-warning">{{ format_currency($pendingBalance) }}</div>
                <small class="text-muted">Releases 24h after match &amp; T+2</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Total Net Credited</div>
                <div class="kpi-value">{{ format_currency($totalCredited) }}</div>
                <small class="text-muted">Online earnings post-commission</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Withdrawn to Bank</div>
                <div class="kpi-value text-primary">{{ format_currency($totalWithdrawn) }}</div>
                <small class="text-muted">{{ $pendingWithdrawalsTotal > 0 ? format_currency($pendingWithdrawalsTotal) . ' pending transfer' : 'Transferred via UTR' }}</small>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Bank & PAN Payout KYC Details -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bank text-success me-2"></i>Bank Account &amp; PAN Payout KYC</span>
                    @if ($owner->payoutReady())
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                            <i class="bi bi-patch-check-fill me-1"></i>Payout Ready ({{ $owner->maskedBankAccount() }})
                        </span>
                    @else
                        <span class="badge bg-warning text-dark">Action Required to Withdraw</span>
                    @endif
                </div>
                <form method="POST" action="{{ route('owner.wallet.payout-details') }}">
                    @csrf
                    @method('PUT')
                    <div class="card-body row g-3 small">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Account Holder / Business Name *</label>
                            <input type="text" name="bank_account_holder" class="form-control" value="{{ old('bank_account_holder', $owner->bank_account_holder ?: $owner->business_name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">PAN Number *</label>
                            <input type="text" name="pan_number" class="form-control text-uppercase" value="{{ old('pan_number', $owner->pan_number) }}" placeholder="ABCDE1234F" maxlength="10" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Bank Account Number *</label>
                            <input type="text" name="bank_account_number" class="form-control" value="{{ old('bank_account_number', $owner->bank_account_number) }}" placeholder="Enter full account no." required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">IFSC Code *</label>
                            <input type="text" name="bank_ifsc" class="form-control text-uppercase" value="{{ old('bank_ifsc', $owner->bank_ifsc) }}" placeholder="HDFC0001234" maxlength="11" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">UPI ID (Optional)</label>
                            <input type="text" name="upi_id" class="form-control" value="{{ old('upi_id', $owner->upi_id) }}" placeholder="turf@icici">
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center bg-transparent">
                        <small class="text-muted"><i class="bi bi-lock-fill me-1"></i>Account number is encrypted at rest.</small>
                        <button type="submit" class="btn btn-outline-primary btn-sm">Save Payout Details</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Request Bank Withdrawal -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-cash-stack text-success me-2"></i>Request Bank Withdrawal</div>
                <form method="POST" action="{{ route('owner.wallet.withdraw') }}">
                    @csrf
                    <div class="card-body small d-grid gap-3">
                        <div class="alert alert-light border mb-0">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Available Balance:</span>
                                <strong class="text-success fs-6">{{ format_currency($availableBalance) }}</strong>
                            </div>
                            <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                Pending match hold clears automatically 24h after match end &amp; T+2 Razorpay settlement so cancellations never cause negative balances.
                            </div>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Withdrawal Amount (₹) *</label>
                            <input type="number" step="0.01" min="500" max="{{ max(500, $availableBalance) }}" name="amount" class="form-control" value="{{ old('amount', $availableBalance >= 500 ? $availableBalance : '') }}" placeholder="Min ₹500" required>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Note (Optional)</label>
                            <input type="text" name="owner_notes" class="form-control" placeholder="e.g. Weekly turf settlement">
                        </div>
                    </div>
                    <div class="card-footer bg-transparent">
                        <button type="submit" class="btn btn-success btn-sm w-100" @disabled(! $owner->payoutReady() || $availableBalance < 500)>
                            <i class="bi bi-send me-1"></i>Request Bank Payout
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Withdrawal Requests Table -->
    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-clock-history text-success me-2"></i>Withdrawal Requests</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr><th>Reference</th><th>Date</th><th>Bank / Account</th><th>Amount</th><th>Status</th><th>UTR / Reference</th></tr>
                </thead>
                <tbody>
                    @forelse ($withdrawals as $w)
                        <tr>
                            <td class="fw-semibold">{{ $w->withdrawal_reference }}</td>
                            <td>{{ $w->created_at?->format('d M Y, h:i A') }}</td>
                            <td>{{ data_get($w->bank_snapshot, 'account_masked', '—') }} &bull; {{ data_get($w->bank_snapshot, 'ifsc', '') }}</td>
                            <td class="fw-bold">{{ format_currency($w->amount) }}</td>
                            <td>
                                @php $badge = match($w->status) { 'paid' => 'success', 'rejected' => 'danger', default => 'warning text-dark' }; @endphp
                                <span class="badge bg-{{ $badge }}">{{ strtoupper($w->status) }}</span>
                            </td>
                            <td>
                                @if ($w->utr_number)
                                    <code>{{ $w->utr_number }}</code>
                                @elseif ($w->admin_notes)
                                    <span class="text-danger">{{ $w->admin_notes }}</span>
                                @else
                                    <span class="text-muted">Awaiting transfer</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No withdrawal requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($withdrawals->hasPages())
            <div class="card-footer">{{ $withdrawals->links() }}</div>
        @endif
    </div>

    <!-- Wallet Ledger Transactions -->
    <div class="card">
        <div class="card-header"><i class="bi bi-journal-text text-success me-2"></i>Wallet Ledger History</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr><th>Ref</th><th>Date</th><th>Description</th><th>Gross</th><th>Commission</th><th>Pending</th><th>Available</th></tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $tx)
                        <tr>
                            <td class="fw-semibold">{{ $tx->reference }}</td>
                            <td>{{ $tx->created_at?->format('d M Y, h:i A') }}</td>
                            <td>
                                {{ $tx->description }}
                                @if ($tx->booking)
                                    <span class="badge bg-light text-dark border ms-1">{{ $tx->booking->booking_reference }}</span>
                                @endif
                            </td>
                            <td>{{ (float) $tx->gross_amount > 0 ? format_currency($tx->gross_amount) : '—' }}</td>
                            <td class="text-danger">{{ (float) $tx->commission_amount > 0 ? '-' . format_currency($tx->commission_amount) : '₹0' }}</td>
                            <td class="{{ (float) $tx->pending_delta >= 0 ? 'text-warning' : 'text-muted' }} fw-semibold">
                                {{ (float) $tx->pending_delta != 0 ? (((float) $tx->pending_delta > 0 ? '+' : '') . format_currency($tx->pending_delta)) : '—' }}
                            </td>
                            <td class="{{ (float) $tx->available_delta >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                                {{ (float) $tx->available_delta != 0 ? (((float) $tx->available_delta > 0 ? '+' : '') . format_currency($tx->available_delta)) : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No wallet ledger entries yet. Online Razorpay bookings credit here automatically.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="card-footer">{{ $transactions->links() }}</div>
        @endif
    </div>
@endsection
