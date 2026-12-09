@extends('layouts.dashboard')

@section('title', 'Invoice ' . $payment->invoice_number)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.transactions.index') }}">Transactions</a></li><li class="breadcrumb-item active">{{ $payment->invoice_number }}</li></ol></nav>
            <h1 class="h3 mb-0">Subscription Receipt: {{ $payment->invoice_number }}</h1>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm" data-action="print"><i class="bi bi-printer me-1"></i>Print Invoice</button>
            <a href="{{ route('admin.transactions.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
        </div>
    </div>

    <div class="card p-4" style="max-width: 720px;">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
            <div>
                <div class="mb-1">@include('partials.brand-logo', ['height' => 26, 'fontSize' => '1.1rem'])</div>
                <div class="small text-muted">{{ setting('company_name', 'SaimanTech') }} &bull; {{ setting('office_address') }}</div>
            </div>
            <div class="text-end">
                <div class="fw-bold">{{ $payment->invoice_number }}</div>
                <span class="badge {{ $payment->status === 'paid' ? 'badge-paid' : 'badge-pending' }}">{{ strtoupper($payment->status) }}</span>
            </div>
        </div>

        <div class="row g-3 small mb-4">
            <div class="col-6">
                <div class="text-muted">Billed To (Turf Owner)</div>
                <div class="fw-bold">{{ $payment->owner?->business_name }}</div>
                <div>{{ $payment->owner?->user?->name }}</div>
                <div class="text-muted">{{ $payment->owner?->email }}</div>
            </div>
            <div class="col-6 text-end">
                <div class="text-muted">Payment Date</div>
                <div class="fw-bold">{{ ($payment->paid_at ?? $payment->created_at)?->format('d M Y, H:i') }}</div>
                <div class="text-muted mt-1">Transaction ID</div>
                <div><code>{{ $payment->transaction_id ?: $payment->razorpay_order_id }}</code></div>
                @if ($payment->razorpay_payment_id)
                    <div class="text-muted mt-1">Razorpay Payment ID</div>
                    <div><code>{{ $payment->razorpay_payment_id }}</code></div>
                @endif
            </div>
        </div>

        <table class="table table-bordered small mb-3">
            <thead class="table-light">
                <tr>
                    <th>Description</th>
                    <th class="text-end">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>{{ $payment->plan?->name ?? 'Owner Plan' }}</strong> ({{ ucfirst($payment->payment_type) }})
                        @if ($payment->plan)
                            <div class="text-muted">{{ $payment->plan->tagline }}</div>
                        @endif
                    </td>
                    <td class="text-end">{{ format_currency($payment->amount) }}</td>
                </tr>
                <tr>
                    <td>GST ({{ setting('gst_enabled') ? setting('gst_percentage', 18) . '%' : 'Not Applied' }})</td>
                    <td class="text-end">{{ format_currency($payment->gst_amount) }}</td>
                </tr>
                <tr class="table-success fw-bold">
                    <td>Total Paid</td>
                    <td class="text-end">{{ format_currency($payment->total_amount) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="small text-muted text-center border-top pt-3">
            Payment Method: {{ $payment->payment_method }} &bull; {{ setting('footer_text') }}
        </div>
    </div>
@endsection
