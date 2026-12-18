@extends('layouts.auth')

@section('title', 'Owner Registration Payment')
@section('hero_title', 'Activate Your Turf Owner Portal')
@section('hero_subtitle', 'Complete your paid Turf Owner onboarding (Starter ₹499, Growth +Services ₹999, or Pro Scale ₹1,999) to unlock your workspace.')

@section('auth_width', '520px')

@section('content')
    <div class="mb-3">
        <span class="badge bg-warning text-dark mb-1">Step 2 of 2 &bull; Paid Owner Activation</span>
        <h3 class="fw-bold mb-1">Complete Registration Payment</h3>
        <p class="text-muted small mb-0">
            Business: <strong>{{ $owner->business_name }}</strong> &bull; Invoice: <strong>{{ $pendingPayment?->invoice_number }}</strong>
        </p>
    </div>

    <!-- Optional Plan Switch Before Payment -->
    <div class="mb-3">
        <label class="form-label small fw-bold text-uppercase text-muted">Selected Owner Plan</label>
        <div class="d-grid gap-2">
            @foreach ($plans as $plan)
                @php $isActivePlan = $pendingPayment && $pendingPayment->plan_id === $plan->id; @endphp
                <a href="{{ route('owner.registration.checkout', ['plan_id' => $plan->id]) }}"
                   class="text-decoration-none border rounded-3 p-2 d-flex justify-content-between align-items-center {{ $isActivePlan ? 'border-success bg-success bg-opacity-10' : 'bg-white' }}">
                    <div>
                        <div class="fw-bold text-dark small">
                            {{ $plan->name }}
                            @if ($isActivePlan)
                                <span class="badge bg-success ms-1">Selected</span>
                            @endif
                        </div>
                        <div class="text-muted" style="font-size: 0.74rem;">{{ $plan->tagline }}</div>
                    </div>
                    <div class="fw-bold text-success">₹{{ number_format((float) $plan->monthly_price, 0) }}</div>
                </a>
            @endforeach
        </div>
    </div>

    @php
        $isAutoRenewMode = (bool) ($pendingPayment?->subscription?->auto_renew ?? false);
        $currentPlanId = $pendingPayment?->plan_id;
        $currentCycle = $pendingPayment?->subscription?->billing_cycle ?? 'monthly';
    @endphp

    <div class="border rounded-3 p-2 px-3 mb-3 bg-white d-flex justify-content-between align-items-center gap-2 small">
        <div>
            <div class="fw-semibold text-dark">
                <i class="bi bi-arrow-repeat text-success me-1"></i>
                Billing Mode: {{ $isAutoRenewMode ? 'Razorpay Auto-Renewal (Recommended)' : 'One-Time Manual Payment' }}
            </div>
            <div class="text-muted" style="font-size: 0.74rem;">
                {{ $isAutoRenewMode ? 'Automatically renews each cycle via Razorpay with email invoices.' : 'Pay once for this period; renew manually later.' }}
            </div>
        </div>
        <a href="{{ route('owner.registration.checkout', ['plan_id' => $currentPlanId, 'billing_cycle' => $currentCycle, 'auto_renew' => $isAutoRenewMode ? 0 : 1]) }}"
           class="btn btn-sm {{ $isAutoRenewMode ? 'btn-outline-secondary' : 'btn-outline-success' }} text-nowrap">
            {{ $isAutoRenewMode ? 'Switch to One-Time' : 'Enable Auto-Renew' }}
        </a>
    </div>

    @if ($pendingPayment)
        <div class="bg-light border rounded-3 p-3 mb-3 small">
            <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Base Registration Fee</span>
                <span>₹{{ number_format((float) data_get($pendingPayment->meta, 'base_registration_price', 499), 2) }}</span>
            </div>
            @if ((float) data_get($pendingPayment->meta, 'services_addon_price', 0) > 0)
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Services Module Add-on</span>
                    <span>+ ₹{{ number_format((float) data_get($pendingPayment->meta, 'services_addon_price', 0), 2) }}</span>
                </div>
            @endif
            @if ((float) data_get($pendingPayment->meta, 'analytics_leads_addon_price', 0) > 0)
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Analytics &amp; Leads CRM Add-on</span>
                    <span>+ ₹{{ number_format((float) data_get($pendingPayment->meta, 'analytics_leads_addon_price', 0), 2) }}</span>
                </div>
            @endif
            @if ((float) $pendingPayment->gst_amount > 0)
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">GST</span>
                    <span>₹{{ number_format((float) $pendingPayment->gst_amount, 2) }}</span>
                </div>
            @endif
            <hr class="my-2">
            <div class="d-flex justify-content-between fs-6 fw-bold text-success">
                <span>Total Payable</span>
                <span>₹{{ number_format((float) $pendingPayment->total_amount, 2) }}</span>
            </div>
            <div class="text-muted mt-1 d-flex justify-content-between align-items-center flex-wrap gap-1" style="font-size: 0.72rem;">
                @if (! empty($pendingPayment->razorpay_subscription_id))
                    <span>Subscription Ref: <code>{{ $pendingPayment->razorpay_subscription_id }}</code></span>
                @else
                    <span>Order Ref: <code>{{ $pendingPayment->razorpay_order_id }}</code></span>
                @endif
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
                const subscriptionId = @json($pendingPayment->razorpay_subscription_id);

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
                        description: @json(($pendingPayment->plan?->name ?? 'Owner Plan') . ' Activation (' . $pendingPayment->invoice_number . ')'),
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

                    if (subscriptionId) {
                        options.subscription_id = subscriptionId;
                    } else {
                        options.amount = {{ (int) round((float) $pendingPayment->total_amount * 100) }};
                        options.currency = 'INR';
                        options.order_id = @json($pendingPayment->razorpay_order_id);
                    }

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
