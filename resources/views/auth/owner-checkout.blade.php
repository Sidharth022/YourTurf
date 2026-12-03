@extends('layouts.auth')

@section('title', 'Owner Registration Payment')
@section('hero_title', 'Activate Your Turf Owner Portal')
@section('hero_subtitle', 'Complete your paid Turf Owner onboarding (Base ₹200, Growth +Services ₹300, or Pro Scale +Analytics & Leads ₹600) to unlock your workspace.')

@section('content')
    <div class="mb-3">
        <span class="badge bg-warning text-dark mb-1">Step 2 of 2 • Paid Owner Activation</span>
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

    @if ($pendingPayment)
        <div class="bg-light border rounded-3 p-3 mb-3 small">
            <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Base Registration Fee</span>
                <span>₹{{ number_format((float) data_get($pendingPayment->meta, 'base_registration_price', 200), 2) }}</span>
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
            <div class="text-muted mt-1" style="font-size: 0.72rem;">
                Order Ref: <code>{{ $pendingPayment->razorpay_order_id }}</code> &bull; Gateway: {{ $gateway->display_name }} ({{ strtoupper($gateway->mode) }})
            </div>
        </div>

        <form action="{{ route('owner.registration.pay') }}" method="POST">
            @csrf
            <input type="hidden" name="payment_id" value="{{ $pendingPayment->id }}">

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

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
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
