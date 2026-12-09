@extends('layouts.auth')

@section('title', 'Forgot Password')
@section('hero_title', 'Recover access to your account.')
@section('hero_subtitle', 'Enter your registered email address and we will send a secure password reset link to your inbox.')

@section('content')
    <div class="mb-4">
        <div class="small fw-semibold text-uppercase mb-1" style="color: #0F7B56; letter-spacing: 0.06em;">Password Recovery</div>
        <h3 class="fw-semibold mb-1">Forgot your password?</h3>
        <p class="text-muted small mb-0">Enter your email address and we'll email you a link to reset it.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success small">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('status') }}
        </div>
    @endif

    <form action="{{ route('password.email') }}" method="POST">
        @csrf
        <div class="mb-4">
            <label for="email" class="form-label small fw-semibold">Registered Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="name@example.com" required autofocus>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-send me-1"></i> Email Password Reset Link
        </button>
    </form>

    <div class="border-top mt-4 pt-3 text-center small">
        Remembered your password? <a href="{{ route('login') }}" class="text-success fw-semibold">Back to Sign In</a>
    </div>
@endsection
