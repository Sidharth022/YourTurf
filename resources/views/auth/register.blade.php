@extends('layouts.auth')

@section('title', 'Create Account')
@section('hero_title', 'Launch your turf or book matches faster.')
@section('hero_subtitle', 'Players join free. Turf owners activate online booking and venue tools in 3 quick steps.')

@section('auth_width', '520px')

@section('content')
    <div class="mb-3">
        <h3 class="fw-semibold mb-1">Create account</h3>
        <p class="text-muted small mb-0">Select your account type to begin.</p>
    </div>

    @php
        $initialRole = old('account_type', request('account_type') === 'owner' ? 'owner' : 'customer');
        $initialPlanId = old('plan_id', request('plan_id'));
        $initialCycle = old('billing_cycle', in_array(request('billing_cycle'), ['monthly', 'yearly'], true) ? request('billing_cycle') : 'monthly');
    @endphp

    <form action="{{ route('register.store') }}" method="POST" id="registerForm">
        @csrf
        <input type="hidden" name="billing_cycle" value="{{ $initialCycle }}">

        <!-- Role Toggle -->
        <div class="btn-group w-100 mb-3" role="group" aria-label="Account Type">
            <input type="radio" class="btn-check" name="account_type" id="typeCustomer" value="customer" {{ $initialRole === 'customer' ? 'checked' : '' }}>
            <label class="btn btn-outline-primary fw-semibold" for="typeCustomer">
                <i class="bi bi-person me-1"></i> Customer <span class="badge bg-success ms-1">FREE ₹0</span>
            </label>

            <input type="radio" class="btn-check" name="account_type" id="typeOwner" value="owner" {{ $initialRole === 'owner' ? 'checked' : '' }}>
            <label class="btn btn-outline-primary fw-semibold" for="typeOwner">
                <i class="bi bi-shop me-1"></i> Turf Owner
            </label>
        </div>

        <!-- Compact 3-Step Indicator (Owner Only) -->
        <div id="ownerStepperBar" class="d-none mb-3">
            <div class="d-flex justify-content-between align-items-center bg-light border rounded-3 px-3 py-2 small">
                <span class="owner-step-dot fw-semibold" data-step-indicator="1">
                    <span class="badge rounded-pill bg-success me-1">1</span>Plan
                </span>
                <span class="text-muted">&rsaquo;</span>
                <span class="owner-step-dot text-muted fw-semibold" data-step-indicator="2">
                    <span class="badge rounded-pill bg-secondary bg-opacity-25 text-dark me-1">2</span>Business
                </span>
                <span class="text-muted">&rsaquo;</span>
                <span class="owner-step-dot text-muted fw-semibold" data-step-indicator="3">
                    <span class="badge rounded-pill bg-secondary bg-opacity-25 text-dark me-1">3</span>Account
                </span>
            </div>
        </div>

        <!-- OWNER STEP 1: Select Plan -->
        <div id="ownerStep1" class="d-none">
            <label class="form-label small fw-semibold mb-2">Choose your plan</label>
            <div class="d-grid gap-2 mb-3">
                @foreach ($plans as $plan)
                    @php
                        $isChecked = $initialPlanId
                            ? (int) $initialPlanId === $plan->id
                            : $loop->first;
                        $shortSummary = match ($plan->slug) {
                            'starter-base' => 'Turf listing & slot bookings',
                            'growth-services' => 'Bookings, services, forms & coupons',
                            'pro-scale' => 'Full platform, CRM & analytics',
                            default => \Illuminate\Support\Str::limit($plan->tagline, 36),
                        };
                    @endphp
                    <label class="border rounded-3 px-3 py-2 bg-white cursor-pointer d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex gap-2 align-items-center">
                            <input
                                type="radio"
                                class="form-check-input mt-0 owner-plan-radio"
                                name="plan_id"
                                value="{{ $plan->id }}"
                                data-plan-price="{{ (int) $plan->monthly_price }}"
                                data-plan-name="{{ $plan->name }}"
                                {{ $isChecked ? 'checked' : '' }}
                            >
                            <div>
                                <div class="fw-semibold small">
                                    {{ $plan->name }}
                                    @if ($plan->is_popular)
                                        <span class="badge bg-success bg-opacity-10 text-success ms-1">Popular</span>
                                    @endif
                                </div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $shortSummary }}</div>
                            </div>
                        </div>
                        <span class="fw-bold text-success small text-nowrap">₹{{ number_format((float) $plan->monthly_price, 0) }}</span>
                    </label>
                @endforeach
            </div>

            <div class="form-check form-switch mb-3 p-2 ps-5 rounded-3 border bg-light small">
                <input class="form-check-input" type="checkbox" name="auto_renew" value="1" id="registerAutoRenew" {{ old('auto_renew', '1') ? 'checked' : '' }}>
                <label class="form-check-label fw-semibold" for="registerAutoRenew">
                    Enable automatic renewal via Razorpay Subscription
                    <div class="text-muted fw-normal" style="font-size: 0.74rem;">Seamless monthly/yearly auto-billing with email invoices. You can turn it off anytime.</div>
                </label>
            </div>

            <button type="button" class="btn btn-primary w-100 py-2 fw-semibold" id="ownerNext1">
                Continue <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </div>

        <!-- OWNER STEP 2: Business Info -->
        <div id="ownerStep2" class="d-none">
            <div class="mb-2">
                <label for="business_name" class="form-label small fw-semibold">Turf / Business Name *</label>
                <input type="text" id="business_name" name="business_name" value="{{ old('business_name') }}" class="form-control" placeholder="e.g. GreenField Sports Arena">
            </div>
            <div class="mb-3">
                @include('partials.location-fields', [
                    'stateName' => 'state',
                    'cityName' => 'city',
                    'stateId' => 'register_state',
                    'cityId' => 'city',
                    'stateValue' => old('state', 'Gujarat'),
                    'cityValue' => old('city', 'Ahmedabad'),
                    'stateColClass' => 'col-md-6',
                    'cityColClass' => 'col-md-6',
                    'wrapperClass' => 'row g-2',
                ])
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary px-3" id="ownerBack2">Back</button>
                <button type="button" class="btn btn-primary flex-grow-1 py-2 fw-semibold" id="ownerNext2">
                    Continue <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>

        <!-- STEP 3 (OR CUSTOMER ACCOUNT FORM): Account Details -->
        <div id="accountStepPanel">
            <div class="row g-2 mb-3">
                <div class="col-12">
                    <label for="name" class="form-label small fw-semibold">Full Name *</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control" placeholder="e.g. Rahul Sharma" required>
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label small fw-semibold">Email *</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="name@example.com" required>
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label small fw-semibold">Phone</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" class="form-control" placeholder="+91 98765 43210">
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label small fw-semibold">Password *</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Min 8 chars" required>
                        <button class="btn btn-outline-secondary" type="button" data-toggle-password="password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label small fw-semibold">Confirm *</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Repeat password" required>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary px-3 d-none" id="ownerBack3">Back</button>
                <button type="submit" id="registerSubmitBtn" class="btn btn-primary flex-grow-1 py-2 fw-semibold">
                    Create Free Account
                </button>
            </div>
        </div>
    </form>

    <hr class="my-3">
    <p class="text-center small mb-0">
        Already registered? <a href="{{ route('login') }}" class="text-success fw-semibold">Sign in</a>
    </p>
@endsection

@push('scripts')
@php
    $initialOwnerStep = ($errors->has('business_name') || $errors->has('city') || $errors->has('state'))
        ? 2
        : ($errors->hasAny(['name', 'email', 'phone', 'password']) ? 3 : 1);
@endphp
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const stepperBar = document.getElementById('ownerStepperBar');
        const step1El = document.getElementById('ownerStep1');
        const step2El = document.getElementById('ownerStep2');
        const accountPanel = document.getElementById('accountStepPanel');
        const back3Btn = document.getElementById('ownerBack3');
        const businessInput = document.getElementById('business_name');
        const submitBtn = document.getElementById('registerSubmitBtn');
        const registerForm = document.getElementById('registerForm');
        const accountRequiredIds = ['name', 'email', 'password', 'password_confirmation'];

        let ownerStep = @json($initialOwnerStep);

        function updateStepIndicators() {
            document.querySelectorAll('[data-step-indicator]').forEach((el) => {
                const s = Number(el.dataset.stepIndicator);
                const badge = el.querySelector('.badge');
                if (s === ownerStep) {
                    el.classList.remove('text-muted');
                    el.classList.add('text-dark');
                    badge.className = 'badge rounded-pill bg-success me-1';
                } else if (s < ownerStep) {
                    el.classList.remove('text-muted');
                    el.classList.add('text-success');
                    badge.className = 'badge rounded-pill bg-success bg-opacity-25 text-success me-1';
                } else {
                    el.classList.add('text-muted');
                    el.classList.remove('text-dark', 'text-success');
                    badge.className = 'badge rounded-pill bg-secondary bg-opacity-25 text-dark me-1';
                }
            });
        }

        function setAccountRequired(state) {
            accountRequiredIds.forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.required = state;
            });
        }

        function renderForm() {
            const role = document.querySelector('input[name="account_type"]:checked')?.value || 'customer';
            const isOwner = role === 'owner';

            if (businessInput) businessInput.required = isOwner && ownerStep === 2;

            if (!isOwner) {
                stepperBar.classList.add('d-none');
                step1El.classList.add('d-none');
                step2El.classList.add('d-none');
                accountPanel.classList.remove('d-none');
                back3Btn.classList.add('d-none');
                setAccountRequired(true);
                submitBtn.textContent = 'Create Free Account';
                return;
            }

            stepperBar.classList.remove('d-none');
            step1El.classList.toggle('d-none', ownerStep !== 1);
            step2El.classList.toggle('d-none', ownerStep !== 2);
            accountPanel.classList.toggle('d-none', ownerStep !== 3);
            back3Btn.classList.toggle('d-none', ownerStep !== 3);
            setAccountRequired(ownerStep === 3);

            const chosenPlan = document.querySelector('.owner-plan-radio:checked');
            const price = chosenPlan ? chosenPlan.getAttribute('data-plan-price') : '499';
            const name = chosenPlan ? chosenPlan.getAttribute('data-plan-name') : 'Starter Base';
            submitBtn.textContent = `Pay ₹${price} & Register (${name})`;

            updateStepIndicators();
        }

        registerForm?.addEventListener('submit', (e) => {
            const role = document.querySelector('input[name="account_type"]:checked')?.value || 'customer';
            if (role === 'owner' && ownerStep < 3) {
                e.preventDefault();
                if (ownerStep === 1) document.getElementById('ownerNext1')?.click();
                else if (ownerStep === 2) document.getElementById('ownerNext2')?.click();
            }
        });

        document.getElementById('ownerNext1')?.addEventListener('click', () => {
            ownerStep = 2;
            renderForm();
        });

        document.getElementById('ownerBack2')?.addEventListener('click', () => {
            ownerStep = 1;
            renderForm();
        });

        document.getElementById('ownerNext2')?.addEventListener('click', () => {
            if (businessInput && !businessInput.value.trim()) {
                businessInput.focus();
                if (typeof window.showToast === 'function') {
                    window.showToast('Please enter your Turf / Business name.', 'warning');
                }
                return;
            }
            ownerStep = 3;
            renderForm();
        });

        document.getElementById('ownerBack3')?.addEventListener('click', () => {
            ownerStep = 2;
            renderForm();
        });

        document.querySelectorAll('input[name="account_type"]').forEach((r) => {
            r.addEventListener('change', () => {
                ownerStep = 1;
                renderForm();
            });
        });

        document.querySelectorAll('.owner-plan-radio').forEach((r) => {
            r.addEventListener('change', renderForm);
        });

        renderForm();
    });
</script>
@endpush
