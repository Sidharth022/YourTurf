@extends('layouts.auth')

@php
    $verifyAmount = (float) ($pendingPayment?->total_amount ?? $pendingPayment?->amount ?? setting('owner_signup_verification_fee', 49));
    $commissionDisplay = rtrim(rtrim(number_format((float) setting('platform_commission_percent', 4), 2, '.', ''), '0'), '.');
@endphp

@section('title', 'Owner Account Verification')
@section('hero_title', 'Verify your Turf Owner account.')
@section('hero_subtitle', 'Complete the one-time ₹' . number_format($verifyAmount, 0) . ' anti-spam verification payment to activate your workspace — zero monthly fees.')

@section('auth_width', '540px')

@section('content')
    <div class="mb-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                Step 2 of 2: Account Verification
            </span>
            <span class="small text-muted">{{ $owner->business_name }}</span>
        </div>
        <h3 class="fw-semibold mb-1">Complete ₹{{ number_format($verifyAmount, 0) }} verification</h3>
        <p class="text-muted small mb-0">
            One-time anti-spam check via Razorpay. Once verified, you pay ₹0/month and only {{ $commissionDisplay }}% commission on online bookings.
        </p>
    </div>

    <div class="alert alert-light border small py-2 mb-3">
        <i class="bi bi-shield-check text-success me-1"></i>
        <strong>Account:</strong> {{ auth()->user()?->email }} &bull;
        <strong>Turf Workspace:</strong> {{ $owner->business_name }}
    </div>

    @if ($pendingPayment)
        <div class="bg-light border rounded-3 p-3 mb-3 small">
            <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">One-Time Owner Account Verification Fee</span>
                <span>₹{{ number_format((float) $pendingPayment->amount, 2) }}</span>
            </div>
            @if ((float) $pendingPayment->gst_amount > 0)
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">GST</span>
                    <span>₹{{ number_format((float) $pendingPayment->gst_amount, 2) }}</span>
                </div>
            @endif
            <div class="d-flex justify-content-between mb-1 text-muted">
                <span>Monthly Subscription Plan</span>
                <span class="text-success fw-semibold">₹0 / month</span>
            </div>
            <hr class="my-2">
            <div class="d-flex justify-content-between fs-6 fw-bold text-success">
                <span>Total Payable</span>
                <span>₹{{ number_format((float) $pendingPayment->total_amount, 2) }}</span>
            </div>
            <div class="text-muted mt-1 d-flex justify-content-between align-items-center flex-wrap gap-1" style="font-size: 0.72rem;">
                <span>Order Ref: <code>{{ $pendingPayment->razorpay_order_id }}</code></span>
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                    <i class="bi bi-shield-lock-fill me-1"></i>{{ $gateway->display_name }} ({{ strtoupper($gateway->mode) }})
                </span>
            </div>
        </div>

        <form action="{{ route('owner.registration.pay') }}" method="POST" id="ownerRegistrationPayForm">
            @csrf
            <input type="hidden" name="payment_id" value="{{ $pendingPayment->id }}">
            <input type="hidden" name="razorpay_order_id" id="regRzpOrderId" value="{{ $pendingPayment->razorpay_order_id }}">
            <input type="hidden" name="razorpay_subscription_id" id="regRzpSubscriptionId" value="{{ $pendingPayment->razorpay_subscription_id }}">
            <input type="hidden" name="razorpay_payment_id" id="regRzpPaymentId">
            <input type="hidden" name="razorpay_signature" id="regRzpSignature">

            <label class="form-label small fw-bold">Select Payment Method</label>
            <div class="list-group mb-3 small">
                <label class="list-group-item d-flex align-items-center gap-2">
                    <input class="form-check-input mt-0" type="radio" name="payment_method" value="razorpay_upi" checked>
                    <i class="bi bi-qr-code text-success"></i> UPI (GPay / PhonePe / Paytm)
                </label>
                <label class="list-group-item d-flex align-items-center gap-2">
                    <input class="form-check-input mt-0" type="radio" name="payment_method" value="razorpay_card">
                    <i class="bi bi-credit-card text-primary"></i> Credit / Debit Card
                </label>
                <label class="list-group-item d-flex align-items-center gap-2">
                    <input class="form-check-input mt-0" type="radio" name="payment_method" value="razorpay_netbanking">
                    <i class="bi bi-bank text-secondary"></i> Net Banking
                </label>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" id="ownerPaySubmitBtn">
                <i class="bi bi-lock-fill me-1"></i> Pay ₹{{ number_format((float) $pendingPayment->total_amount, 0) }} &amp; Activate Owner Portal
            </button>
        </form>
    @else
        <div class="alert alert-warning small">
            Unable to prepare your Razorpay verification order right now. Please refresh or contact platform support.
        </div>
    @endif

    <div class="text-center mt-3">
        <form action="{{ route('logout') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-link btn-sm text-muted text-decoration-none">Sign out &amp; pay later</button>
        </form>
    </div>
@endsection

@if (! empty($pendingPayment) && ! empty($hasRazorpayCheckout))
    @push('scripts')
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const form = document.getElementById('ownerRegistrationPayForm');
                const btn = document.getElementById('ownerPaySubmitBtn');
                const paymentIdInput = document.getElementById('regRzpPaymentId');
                const signatureInput = document.getElementById('regRzpSignature');
                const orderIdInput = document.getElementById('regRzpOrderId');
                const subscriptionIdInput = document.getElementById('regRzpSubscriptionId');
                if (!form || !btn) return;

                const originalBtnHtml = btn.innerHTML;

                form.addEventListener('submit', function (e) {
                    if (paymentIdInput.value && signatureInput.value) {
                        return;
                    }
                    if (typeof window.Razorpay === 'undefined') {
                        return;
                    }

                    e.preventDefault();
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Opening Razorpay Checkout...';

                    const options = {
                        key: @json($gateway->key_id),
                        name: @json(setting('site_name', 'YourTurf')),
                        description: @json('Owner Account Verification (' . $pendingPayment->invoice_number . ')'),
                        amount: {{ (int) round((float) $pendingPayment->total_amount * 100) }},
                        currency: 'INR',
                        order_id: @json($pendingPayment->razorpay_order_id),
                        prefill: {
                            name: @json(auth()->user()?->name ?? $owner->business_name),
                            email: @json(auth()->user()?->email ?? $owner->email),
                            contact: @json(auth()->user()?->phone ?? $owner->phone ?? ''),
                        },
                        notes: {
                            invoice_number: @json($pendingPayment->invoice_number),
                            owner_id: '{{ $owner->id }}',
                        },
                        theme: {
                            color: '#0F7B56',
                        },
                        handler: function (response) {
                            if (orderIdInput && response.razorpay_order_id) {
                                orderIdInput.value = response.razorpay_order_id;
                            }
                            if (subscriptionIdInput && response.razorpay_subscription_id) {
                                subscriptionIdInput.value = response.razorpay_subscription_id;
                            }
                            paymentIdInput.value = response.razorpay_payment_id;
                            signatureInput.value = response.razorpay_signature;
                            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Verifying Payment...';
                            form.submit();
                        },
                        modal: {
                            ondismiss: function () {
                                btn.disabled = false;
                                btn.innerHTML = originalBtnHtml;
                                if (typeof window.showToast === 'function') {
                                    window.showToast('Razorpay payment cancelled. Click Pay to retry.', 'warning');
                                }
                            },
                        },
                    };

                    const rzp = new window.Razorpay(options);
                    rzp.on('payment.failed', function (resp) {
                        btn.disabled = false;
                        btn.innerHTML = originalBtnHtml;
                        const reason = resp?.error?.description || 'Payment failed. Please retry.';
                        if (typeof window.showToast === 'function') {
                            window.showToast(reason, 'error');
                        }
                    });
                    rzp.open();
                });
            });
        </script>
    @endpush
@endif
