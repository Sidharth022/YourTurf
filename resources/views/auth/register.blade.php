@extends('layouts.auth')

@section('title', 'Create Account')
@section('hero_title', 'Launch your turf or book matches faster.')
@section('hero_subtitle', 'Zero monthly fees. Players book free and turf owners go live with a single transparent online booking commission.')

@section('auth_width', '520px')

@section('content')
    <div class="mb-3">
        <h3 class="fw-semibold mb-1">Create free account</h3>
        <p class="text-muted small mb-0">Select your account type to begin.</p>
    </div>

    @php
        $initialRole = old('account_type', request('account_type') === 'owner' ? 'owner' : 'customer');
        $commissionRate = rtrim(rtrim(number_format((float) setting('platform_commission_percent', 4), 2, '.', ''), '0'), '.');
        $signupFee = (float) setting('owner_signup_verification_fee', 49);
        $signupFeeLabel = number_format($signupFee, 0);
    @endphp

    <form action="{{ route('register.store') }}" method="POST" id="registerForm">
        @csrf

        <!-- Role Toggle -->
        <div class="btn-group w-100 mb-3" role="group" aria-label="Account Type">
            <input type="radio" class="btn-check" name="account_type" id="typeCustomer" value="customer" {{ $initialRole === 'customer' ? 'checked' : '' }}>
            <label class="btn btn-outline-primary fw-semibold" for="typeCustomer">
                <i class="bi bi-person me-1"></i> Customer <span class="badge bg-success ms-1">FREE ₹0</span>
            </label>

            <input type="radio" class="btn-check" name="account_type" id="typeOwner" value="owner" {{ $initialRole === 'owner' ? 'checked' : '' }}>
            <label class="btn btn-outline-primary fw-semibold" for="typeOwner">
                <i class="bi bi-shop me-1"></i> Turf Owner
                @if ($signupFee > 0)
                    <span class="badge bg-dark ms-1">₹{{ $signupFeeLabel }} Verify</span>
                @else
                    <span class="badge bg-success ms-1">FREE ₹0</span>
                @endif
            </label>
        </div>

        <!-- Compact 2-Step Indicator (Owner Only) -->
        <div id="ownerStepperBar" class="d-none mb-3">
            <div class="d-flex justify-content-between align-items-center bg-light border rounded-3 px-3 py-2 small">
                <span class="owner-step-dot fw-semibold" data-step-indicator="1">
                    <span class="badge rounded-pill bg-success me-1">1</span>Business Details
                </span>
                <span class="text-muted">&rsaquo;</span>
                <span class="owner-step-dot text-muted fw-semibold" data-step-indicator="2">
                    <span class="badge rounded-pill bg-secondary bg-opacity-25 text-dark me-1">2</span>Owner Account
                </span>
            </div>
        </div>

        <!-- OWNER STEP 1: Business Info -->
        <div id="ownerStep1" class="d-none">
            <div class="alert alert-light border small py-2 mb-3">
                <i class="bi bi-shield-check text-success me-1"></i>
                @if ($signupFee > 0)
                    <strong>₹{{ $signupFeeLabel }} one-time verification • ₹0/month:</strong> Anti-spam Razorpay check after email OTP. Single <strong>{{ $commissionRate }}% commission</strong> on online bookings.
                @else
                    <strong>Free forever to join (₹0):</strong> No monthly fee. Pay just <strong>{{ $commissionRate }}% commission</strong> on online bookings.
                @endif
            </div>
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

            <button type="button" class="btn btn-primary w-100 py-2 fw-semibold" id="ownerNext1">
                Continue <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </div>

        <!-- STEP 2 (OR CUSTOMER ACCOUNT FORM): Account Details -->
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
                <button type="button" class="btn btn-outline-secondary px-3 d-none" id="ownerBack2">Back</button>
                <button type="submit" id="registerSubmitBtn" class="btn btn-primary flex-grow-1 py-2 fw-semibold">
                    Create Free Account
                </button>
            </div>
            <p class="small text-muted text-center mt-2 mb-0">
                By creating an account, you agree to our
                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" class="text-success">Terms</a>,
                <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener" class="text-success">Privacy Policy</a> and
                <a href="{{ route('legal.refund') }}" target="_blank" rel="noopener" class="text-success">Refund &amp; Return Policy</a>.
            </p>
        </div>
    </form>

    <hr class="my-3">
    <p class="text-center small mb-0">
        Already registered? <a href="{{ route('login') }}" class="text-success fw-semibold">Sign in</a>
    </p>
@endsection

@push('scripts')
@php
    $initialOwnerStep = ($errors->hasAny(['name', 'email', 'phone', 'password']) && ! $errors->hasAny(['business_name', 'city', 'state']))
        ? 2
        : 1;
@endphp
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const stepperBar = document.getElementById('ownerStepperBar');
        const step1El = document.getElementById('ownerStep1');
        const accountPanel = document.getElementById('accountStepPanel');
        const back2Btn = document.getElementById('ownerBack2');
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

            if (businessInput) businessInput.required = isOwner && ownerStep === 1;

            if (!isOwner) {
                stepperBar.classList.add('d-none');
                step1El.classList.add('d-none');
                accountPanel.classList.remove('d-none');
                back2Btn.classList.add('d-none');
                setAccountRequired(true);
                submitBtn.textContent = 'Create Free Account';
                return;
            }

            stepperBar.classList.remove('d-none');
            step1El.classList.toggle('d-none', ownerStep !== 1);
            accountPanel.classList.toggle('d-none', ownerStep !== 2);
            back2Btn.classList.toggle('d-none', ownerStep !== 2);
            setAccountRequired(ownerStep === 2);
            submitBtn.textContent = @json($signupFee > 0 ? ('Create Account & Pay ₹' . $signupFeeLabel . ' Verification') : 'Create Free Owner Account');

            updateStepIndicators();
        }

        registerForm?.addEventListener('submit', (e) => {
            const role = document.querySelector('input[name="account_type"]:checked')?.value || 'customer';
            if (role === 'owner' && ownerStep < 2) {
                e.preventDefault();
                document.getElementById('ownerNext1')?.click();
            }
        });

        document.getElementById('ownerNext1')?.addEventListener('click', () => {
            if (businessInput && !businessInput.value.trim()) {
                businessInput.focus();
                if (typeof window.showToast === 'function') {
                    window.showToast('Please enter your Turf / Business name.', 'warning');
                }
                return;
            }
            ownerStep = 2;
            renderForm();
        });

        back2Btn?.addEventListener('click', () => {
            ownerStep = 1;
            renderForm();
        });

        document.querySelectorAll('input[name="account_type"]').forEach((r) => {
            r.addEventListener('change', () => {
                ownerStep = 1;
                renderForm();
            });
        });

        renderForm();
    });
</script>
@endpush
