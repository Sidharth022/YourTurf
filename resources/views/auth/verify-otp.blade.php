@extends('layouts.auth')

@section('title', 'Verify Email OTP')
@section('hero_title', 'Verify your email address.')
@section('hero_subtitle', 'Enter the 6-digit one-time verification code sent to your inbox to activate your YourTurf account.')

@section('content')
    <div class="mb-4">
        <div class="auth-eyebrow">Email Verification</div>
        <h3 class="fw-semibold mb-1">Enter 6-digit OTP</h3>
        <p class="text-muted small mb-0">
            We sent a verification code to <strong>{{ $user->email }}</strong>
            <span class="badge bg-light text-dark border ms-1">{{ $user->isOwner() ? 'Turf Owner' : 'Customer' }}</span>
        </p>
    </div>

    <form action="{{ route('otp.verify.submit') }}" method="POST" id="otpVerifyForm">
        @csrf
        <div class="mb-3">
            <label for="otp" class="form-label small fw-semibold">Verification Code *</label>
            <input
                type="text"
                id="otp"
                name="otp"
                value="{{ old('otp') }}"
                class="form-control form-control-lg text-center fw-bold @error('otp') is-invalid @enderror"
                style="letter-spacing: 0.45rem; font-size: 1.45rem;"
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                placeholder="000000"
                autocomplete="one-time-code"
                required
                autofocus
            >
            @if ($latestOtp?->expires_at)
                <div class="form-text small text-center mt-2">
                    Code expires in <strong id="otpExpiryTimer" data-expires-at="{{ $latestOtp->expires_at->toIso8601String() }}">10:00</strong>
                </div>
            @endif
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-shield-check me-1"></i> Verify OTP &amp; Continue
        </button>
    </form>

    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top small">
        <form action="{{ route('otp.verify.resend') }}" method="POST" id="resendOtpForm">
            @csrf
            <button type="submit" class="btn btn-link btn-sm p-0 text-success fw-semibold text-decoration-none" id="resendOtpBtn" {{ $cooldown > 0 ? 'disabled' : '' }}>
                @if ($cooldown > 0)
                    Resend OTP (<span id="resendCooldownSec">{{ $cooldown }}</span>s)
                @else
                    Resend OTP
                @endif
            </button>
        </form>

        <a href="{{ route('register') }}" class="text-muted text-decoration-none">
            <i class="bi bi-pencil-square me-1"></i> Change Email
        </a>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const otpInput = document.getElementById('otp');
        if (otpInput) {
            otpInput.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 6);
            });
        }

        const expiryEl = document.getElementById('otpExpiryTimer');
        if (expiryEl && expiryEl.dataset.expiresAt) {
            const expiresMs = new Date(expiryEl.dataset.expiresAt).getTime();
            const updateExpiry = () => {
                const diff = Math.max(0, Math.floor((expiresMs - Date.now()) / 1000));
                const m = String(Math.floor(diff / 60)).padStart(2, '0');
                const s = String(diff % 60).padStart(2, '0');
                expiryEl.textContent = diff > 0 ? `${m}:${s}` : 'Expired';
                if (diff === 0) expiryEl.classList.add('text-danger');
            };
            updateExpiry();
            setInterval(updateExpiry, 1000);
        }

        const resendBtn = document.getElementById('resendOtpBtn');
        const cooldownSpan = document.getElementById('resendCooldownSec');
        if (resendBtn && cooldownSpan) {
            let remaining = Number(cooldownSpan.textContent || 0);
            const timer = setInterval(() => {
                remaining -= 1;
                if (remaining <= 0) {
                    clearInterval(timer);
                    resendBtn.disabled = false;
                    resendBtn.textContent = 'Resend OTP';
                } else {
                    cooldownSpan.textContent = String(remaining);
                }
            }, 1000);
        }
    });
</script>
@endpush
