@extends('layouts.auth')

@section('title', 'Reset Password')
@section('hero_title', 'Choose a new password.')
@section('hero_subtitle', 'Set a strong password of at least 8 characters to secure your Admin, Owner, or Player account.')

@section('content')
    <div class="mb-4">
        <div class="small fw-semibold text-uppercase mb-1" style="color: #0F7B56; letter-spacing: 0.06em;">Set New Password</div>
        <h3 class="fw-semibold mb-1">Reset your password</h3>
        <p class="text-muted small mb-0">Enter your email and choose a new password below.</p>
    </div>

    <form action="{{ route('password.update') }}" method="POST">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
            </div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">New Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Min 8 characters" required>
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Toggle Password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label small fw-semibold">Confirm New Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-muted"></i></span>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Repeat password" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Reset Password
        </button>
    </form>

    <div class="border-top mt-4 pt-3 text-center small">
        <a href="{{ route('login') }}" class="text-success fw-semibold">Back to Sign In</a>
    </div>
@endsection
