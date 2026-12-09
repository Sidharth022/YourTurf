@extends('layouts.dashboard')

@section('title', 'Invoice Receipt ' . $payment->invoice_number)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.subscription.index') }}">Subscription</a></li><li class="breadcrumb-item active">{{ $payment->invoice_number }}</li></ol></nav>
            <h1 class="h3 mb-0">Subscription Receipt</h1>
        </div>
        <button type="button" class="btn btn-outline-primary btn-sm" data-action="print">
            <i class="bi bi-printer me-1"></i>Print Receipt
        </button>
    </div>

    <div class="card p-4 mx-auto" style="max-width:760px;">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <div class="mb-1">@include('partials.brand-logo', ['height' => 26, 'fontSize' => '1.1rem'])</div>
                <div class="small text-muted">{{ setting('company_name', 'SaimanTech') }} &bull; {{ setting('office_address', 'Ahmedabad, Gujarat') }}</div>
            </div>
            <div class="text-end">
                <span class="badge badge-{{ $payment->status === 'paid' ? 'paid' : 'pending' }} mb-1">{{ strtoupper($payment->status) }}</span>
                <div class="fw-bold">{{ $payment->invoice_number }}</div>
                <small class="text-muted">{{ $payment->paid_at?->format('d M Y, H:i') ?? $payment->created_at?->format('d M Y, H:i') }}</small>
            </div>
        </div>

        <div class="row g-3 small mb-4">
            <div class="col-md-6">
                <div class="text-muted text-uppercase fw-bold mb-1">Billed To</div>
                <div class="fw-bold">{{ $payment->owner?->business_name }}</div>
                <div>{{ $payment->owner?->email }}</div>
                <div>{{ $payment->owner?->city }} {{ $payment->owner?->state }}</div>
                @if ($payment->owner?->gst_number)
                    <div>GSTIN: {{ $payment->owner->gst_number }}</div>
                @endif
            </div>
            <div class="col-md-6 text-md-end">
                <div class="text-muted text-uppercase fw-bold mb-1">Payment Details</div>
                <div><strong>Plan:</strong> {{ $payment->plan?->name ?? 'SaaS Plan' }}</div>
                <div><strong>Method:</strong> {{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }}</div>
                <div><strong>Transaction ID:</strong> <code>{{ $payment->transaction_id ?? $payment->razorpay_payment_id ?? '—' }}</code></div>
                @if ($payment->razorpay_order_id)
                    <div><strong>Razorpay Order:</strong> <code>{{ $payment->razorpay_order_id }}</code></div>
                @endif
                @if ($payment->razorpay_payment_id)
                    <div><strong>Razorpay Payment:</strong> <code>{{ $payment->razorpay_payment_id }}</code></div>
                @endif
            </div>
        </div>

        <table class="table table-bordered small mb-4">
            <thead class="table-light">
                <tr>
                    <th>Description</th>
                    <th class="text-end">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $payment->plan?->name }} ({{ ucfirst($payment->payment_type) }})</td>
                    <td class="text-end">{{ format_currency($payment->amount) }}</td>
                </tr>
                <tr>
                    <td>GST</td>
                    <td class="text-end">{{ format_currency($payment->gst_amount) }}</td>
                </tr>
                <tr class="table-success fw-bold">
                    <td>Total Paid</td>
                    <td class="text-end">{{ format_currency($payment->total_amount) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="text-center small text-muted">
            Thank you for partnering with {{ setting('company_name', 'SaimanTech') }}.
        </div>
    </div>
@endsection
