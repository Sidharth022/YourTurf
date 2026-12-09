@extends('layouts.auth')

@section('title', 'Sign In')
@section('hero_title', 'Welcome back to YourTurf.')
@section('hero_subtitle', 'Sign in to manage venues, plans, teams, and player experiences from one unified platform.')

@section('content')
    <div class="mb-4">
        <div class="small fw-semibold text-uppercase mb-1" style="color: #0F7B56; letter-spacing: 0.06em;">Account Sign In</div>
        <h3 class="fw-semibold mb-1">Sign in to your account</h3>
        <p class="text-muted small mb-0">Continue to your Admin, Venue Owner, or Player workspace.</p>
    </div>

    <form action="{{ route('login.attempt') }}" method="POST">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="name@example.com" required autofocus>
            </div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Toggle Password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                <label class="form-check-label small" for="remember">Remember me</label>
            </div>
            <a href="{{ route('password.request') }}" class="small text-success fw-semibold text-decoration-none">Forgot password?</a>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>
    </form>

    <div class="border-top mt-4 pt-3">
        <p class="text-center small mb-2">
            Don't have an account? <a href="{{ route('register') }}" class="text-success fw-semibold">Create Account</a>
        </p>
        <div class="bg-light border rounded-3 p-2 small text-muted text-center">
            <div class="fw-semibold text-dark mb-1">Demo Credentials (password: <code>password</code>)</div>
            <div>Admin: <code>admin@turfsaas.test</code> &bull; Customer: <code>customer@turfsaas.test</code></div>
            <div>Owner (₹300): <code>owner@turfsaas.test</code> &bull; Pro (₹600): <code>pro@turfsaas.test</code></div>
        </div>
    </div>
@endsection
