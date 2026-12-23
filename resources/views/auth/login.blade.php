@extends('layouts.auth')

@section('title', 'Sign In')
@section('hero_title', 'Welcome back to YourTurf.')
@section('hero_subtitle', 'Sign in to manage venues, bookings, payouts and player experiences from one unified platform.')

@section('content')
    <div class="mb-4">
        <h3 class="mb-1">Sign in to your account</h3>
        <p class="text-muted mb-0">Continue to your admin, venue owner or player workspace.</p>
    </div>

    <form action="{{ route('login.attempt') }}" method="POST">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="name@company.com" autocomplete="email" required autofocus>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label">Password</label>
                <a href="{{ route('password.request') }}" class="small fw-medium mb-2">Forgot password?</a>
            </div>
            <div class="input-group">
                <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" autocomplete="current-password" required>
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Show or hide password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="form-check mb-4">
            <input type="checkbox" class="form-check-input" id="remember" name="remember">
            <label class="form-check-label" for="remember">Keep me signed in</label>
        </div>

        <button type="submit" class="btn btn-primary w-100">
            Sign in
        </button>
    </form>

    <p class="text-center text-muted mt-4 mb-0">
        Don't have an account? <a href="{{ route('register') }}" class="fw-semibold">Create one</a>
    </p>

   <!--  <div class="auth-divider">Demo access</div>

    <details class="auth-demo">
        <summary>
            <span><i class="bi bi-key me-2 text-muted"></i>Demo credentials</span>
            <i class="bi bi-chevron-down"></i>
        </summary>
        <div class="auth-demo-body">
            <div class="auth-demo-row"><span>Admin</span><code>admin@turfsaas.test</code></div>
            <div class="auth-demo-row"><span>Customer</span><code>customer@turfsaas.test</code></div>
            <div class="auth-demo-row"><span>Owner (Growth)</span><code>owner@turfsaas.test</code></div>
            <div class="auth-demo-row"><span>Owner (Pro)</span><code>pro@turfsaas.test</code></div>
            <div class="auth-demo-row pt-1 mt-1 border-top"><span>Password</span><code>password</code></div>
        </div>
    </details> -->
@endsection
