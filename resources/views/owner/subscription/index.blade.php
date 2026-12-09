@extends('layouts.dashboard')

@section('title', 'Subscription & Invoices')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Subscription &amp; Billing</li></ol></nav>
            <h1 class="h3 mb-0">SaaS Subscription &amp; Invoices</h1>
        </div>
        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-success active" data-cycle-toggle="monthly">Monthly Billing</button>
            <button type="button" class="btn btn-outline-success" data-cycle-toggle="yearly">Yearly Billing</button>
        </div>
    </div>

    <!-- Active Plan Banner -->
    <div class="card border-success mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-success mb-2">{{ $activeSubscription ? strtoupper($activeSubscription->status) : 'NO ACTIVE PLAN' }}</span>
                <h4 class="fw-bold mb-1">{{ $currentPlan?->name ?? 'Choose a YourTurf Plan' }}</h4>
                <p class="text-muted small mb-0">
                    @if ($activeSubscription)
                        Billing Cycle: <strong>{{ ucfirst($activeSubscription->billing_cycle) }}</strong> &bull;
                        Started: {{ $activeSubscription->starts_at?->format('d M Y') ?? '—' }} &bull;
                        Ends: {{ $activeSubscription->ends_at?->format('d M Y') ?? '—' }}
                    @else
                        Select any modular plan below to unlock Turfs, Services, Staff, and Analytics.
                    @endif
                </p>
            </div>
            <div class="d-flex flex-wrap gap-3 small">
                <div class="px-3 py-2 bg-light rounded border text-center">
                    <div class="text-muted">Turfs</div>
                    <strong>{{ $usage['turfs'] }} / {{ $currentPlan ? $currentPlan->formatLimit($currentPlan->max_turfs) : '0' }}</strong>
                </div>
                <div class="px-3 py-2 bg-light rounded border text-center">
                    <div class="text-muted">Grounds</div>
                    <strong>{{ $usage['grounds'] }} / {{ $currentPlan ? $currentPlan->formatLimit($currentPlan->max_grounds) : '0' }}</strong>
                </div>
                <div class="px-3 py-2 bg-light rounded border text-center">
                    <div class="text-muted">Services</div>
                    <strong>{{ $usage['services'] }} / {{ $currentPlan ? $currentPlan->formatLimit($currentPlan->max_services) : '0' }}</strong>
                </div>
                <div class="px-3 py-2 bg-light rounded border text-center">
                    <div class="text-muted">Staff</div>
                    <strong>{{ $usage['staff'] }} / {{ $currentPlan ? $currentPlan->formatLimit($currentPlan->max_staff) : '0' }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Available Plans -->
    <div class="row g-4 mb-4">
        @foreach ($plans as $plan)
            @php
                $isCurrent = $currentPlan && (int) $currentPlan->id === (int) $plan->id;
            @endphp
            <div class="col-lg-4">
                <div class="card h-100 p-4 {{ $isCurrent ? 'border-success border-2 shadow' : '' }}">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="mb-0">{{ $plan->name }}</h5>
                            <small class="text-muted">{{ $plan->tagline }}</small>
                        </div>
                        @if ($isCurrent)
                            <span class="badge bg-success">Current Plan</span>
                        @elseif ($plan->is_popular)
                            <span class="badge bg-primary">Popular</span>
                        @endif
                    </div>

                    <div class="my-3">
                        <span class="fs-2 fw-bold text-success" data-plan-price data-monthly="₹{{ number_format((float) $plan->monthly_price, 0) }}" data-yearly="₹{{ number_format((float) $plan->yearly_price, 0) }}">
                            ₹{{ number_format((float) $plan->monthly_price, 0) }}
                        </span>
                        <span class="text-muted small" data-plan-cycle-label>/ month</span>
                    </div>

                    <ul class="list-unstyled small d-grid gap-2 mb-4">
                        @foreach ($plan->highlights ?? [] as $line)
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>{{ $line }}</li>
                        @endforeach
                    </ul>

                    <form method="POST" action="{{ route('owner.subscription.checkout') }}" class="mt-auto subscription-plan-form" data-plan-name="{{ $plan->name }}">
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                        <input type="hidden" name="billing_cycle" value="monthly" class="billing-cycle-input">
                        <div class="mb-2">
                            <select name="payment_method" class="form-select form-select-sm">
                                <option value="razorpay_upi">Razorpay UPI / QR</option>
                                <option value="razorpay_card">Debit / Credit Card</option>
                                <option value="razorpay_netbanking">NetBanking</option>
                            </select>
                        </div>
                        <button type="submit" class="btn {{ $isCurrent ? 'btn-outline-success' : 'btn-success' }} w-100 btn-sm">
                            {{ $isCurrent ? 'Renew ' . $plan->name : 'Switch / Upgrade to ' . $plan->name }}
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Subscription Invoice History -->
    <div class="card">
        <div class="card-header"><i class="bi bi-receipt text-success me-2"></i>Subscription Invoices &amp; Payment Receipts</div>
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Date</th>
                        <th>Plan</th>
                        <th>Type</th>
                        <th>Total Paid</th>
                        <th>Status</th>
                        <th>Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="fw-bold">{{ $payment->invoice_number }}</td>
                            <td>{{ $payment->paid_at?->format('d M Y') ?? $payment->created_at?->format('d M Y') }}</td>
                            <td>{{ $payment->plan?->name ?? '—' }}</td>
                            <td><span class="badge bg-light text-dark border text-capitalize">{{ $payment->payment_type }}</span></td>
                            <td class="fw-semibold">{{ format_currency($payment->total_amount) }}</td>
                            <td><span class="badge badge-{{ $payment->status === 'paid' ? 'paid' : 'pending' }}">{{ ucfirst($payment->status) }}</span></td>
                            <td>
                                <a href="{{ route('owner.subscription.receipt', $payment) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-printer me-1"></i>Receipt
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No invoices yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="card-footer">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const cycleButtons = document.querySelectorAll('[data-cycle-toggle]');
    cycleButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const cycle = this.getAttribute('data-cycle-toggle');
            cycleButtons.forEach(function (b) {
                b.classList.toggle('btn-success', b === btn);
                b.classList.toggle('active', b === btn);
                b.classList.toggle('btn-outline-success', b !== btn);
            });
            document.querySelectorAll('[data-plan-price]').forEach(function (el) {
                el.textContent = el.getAttribute('data-' + cycle);
            });
            document.querySelectorAll('[data-plan-cycle-label]').forEach(function (el) {
                el.textContent = cycle === 'yearly' ? '/ year' : '/ month';
            });
            document.querySelectorAll('.billing-cycle-input').forEach(function (inp) {
                inp.value = cycle;
            });
        });
    });
});
</script>
@if (! empty($hasRazorpayCheckout))
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const createOrderUrl = @json(route('owner.subscription.create-order'));
    const verifyUrl = @json(route('owner.subscription.verify'));

    document.querySelectorAll('.subscription-plan-form').forEach(function (form) {
        form.addEventListener('submit', async function (e) {
            if (typeof window.Razorpay === 'undefined') return;
            e.preventDefault();

            const btn = form.querySelector('button[type="submit"]');
            const origText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Creating Order...';

            const formData = new FormData(form);
            try {
                const orderRes = await fetch(createOrderUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        plan_id: formData.get('plan_id'),
                        billing_cycle: formData.get('billing_cycle'),
                    }),
                });
                const orderPayload = await orderRes.json();
                if (!orderRes.ok || !orderPayload.ok) {
                    throw new Error(orderPayload.message || 'Unable to start Razorpay checkout.');
                }

                const options = {
                    key: orderPayload.key_id,
                    amount: orderPayload.amount_paise,
                    currency: orderPayload.currency || 'INR',
                    name: orderPayload.name,
                    description: orderPayload.description,
                    order_id: orderPayload.order_id,
                    prefill: orderPayload.prefill || {},
                    theme: { color: '#0F7B56' },
                    handler: async function (rzpResponse) {
                        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Verifying...';
                        try {
                            const verifyRes = await fetch(verifyUrl, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                body: JSON.stringify({
                                    payment_id: orderPayload.payment_id,
                                    razorpay_order_id: rzpResponse.razorpay_order_id || orderPayload.order_id,
                                    razorpay_payment_id: rzpResponse.razorpay_payment_id,
                                    razorpay_signature: rzpResponse.razorpay_signature,
                                    payment_method: formData.get('payment_method'),
                                }),
                            });
                            const verifyPayload = await verifyRes.json();
                            if (!verifyRes.ok || !verifyPayload.ok) {
                                throw new Error(verifyPayload.message || 'Payment verification failed.');
                            }
                            window.location.href = verifyPayload.redirect_url;
                        } catch (err) {
                            btn.disabled = false;
                            btn.innerHTML = origText;
                            if (typeof window.showToast === 'function') window.showToast(err.message, 'error');
                        }
                    },
                    modal: {
                        ondismiss: function () {
                            btn.disabled = false;
                            btn.innerHTML = origText;
                            if (typeof window.showToast === 'function') window.showToast('Razorpay payment cancelled.', 'warning');
                        },
                    },
                };

                const rzp = new window.Razorpay(options);
                rzp.on('payment.failed', function (resp) {
                    btn.disabled = false;
                    btn.innerHTML = origText;
                    if (typeof window.showToast === 'function') {
                        window.showToast(resp?.error?.description || 'Payment failed.', 'error');
                    }
                });
                rzp.open();
            } catch (err) {
                btn.disabled = false;
                btn.innerHTML = origText;
                if (typeof window.showToast === 'function') window.showToast(err.message, 'error');
            }
        });
    });
});
</script>
@endif
@endpush
