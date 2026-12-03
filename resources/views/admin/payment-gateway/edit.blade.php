@extends('layouts.dashboard')

@section('title', 'Payment Gateway Config')

@section('content')
    <div class="mb-4">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Payment Gateway</li></ol></nav>
        <h1 class="h3 mb-0">Single Platform Payment Gateway (Razorpay)</h1>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card p-4">
                <form action="{{ route('admin.payment-gateway.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="bi bi-bank text-success me-2"></i>Razorpay API Credentials</h5>
                        <div class="btn-group btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="mode" id="modeTest" value="test" {{ old('mode', $gateway->mode) === 'test' ? 'checked' : '' }}>
                            <label class="btn btn-outline-warning text-dark fw-semibold" for="modeTest">Test Mode</label>
                            <input type="radio" class="btn-check" name="mode" id="modeLive" value="live" {{ old('mode', $gateway->mode) === 'live' ? 'checked' : '' }}>
                            <label class="btn btn-outline-success fw-semibold" for="modeLive">Live Mode</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Razorpay Key ID *</label>
                        <input type="text" name="key_id" value="{{ old('key_id', $gateway->key_id) }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">
                            Razorpay Key Secret
                            @if ($gateway->key_secret)
                                <span class="badge bg-success ms-1">Encrypted &amp; Stored</span>
                            @endif
                        </label>
                        <input type="password" name="key_secret" class="form-control" placeholder="Leave blank to keep existing encrypted secret">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">
                            Webhook Secret
                            @if ($gateway->webhook_secret)
                                <span class="badge bg-success ms-1">Encrypted &amp; Stored</span>
                            @endif
                        </label>
                        <input type="password" name="webhook_secret" class="form-control" placeholder="Leave blank to keep existing webhook secret">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Webhook Callback URL (Readonly)</label>
                        <input type="text" class="form-control bg-light" value="{{ $webhookUrl }}" readonly>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="gwActive" {{ old('is_active', $gateway->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold" for="gwActive">Gateway Active for Owner Registration &amp; Bookings</label>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save Gateway Config</button>
                    </div>
                </form>

                <hr class="my-4">
                <form action="{{ route('admin.payment-gateway.test') }}" method="POST" class="d-flex justify-content-between align-items-center">
                    @csrf
                    <div class="small text-muted">
                        Last Tested: <strong>{{ $gateway->last_tested_at?->diffForHumans() ?? 'Never' }}</strong>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-plug me-1"></i>Test Razorpay Connection
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card p-4">
                <h6 class="fw-bold mb-2">Security &amp; Encryption</h6>
                <p class="small text-muted mb-2">Secrets are encrypted at rest via Laravel <code>Crypt</code> using your application key.</p>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    <li><i class="bi bi-check-circle-fill text-success me-2"></i>Separate Subscription vs Booking ledgers</li>
                    <li><i class="bi bi-check-circle-fill text-success me-2"></i>HMAC-SHA256 signature verification</li>
                    <li><i class="bi bi-check-circle-fill text-success me-2"></i>Supports UPI, Cards &amp; Net Banking</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
