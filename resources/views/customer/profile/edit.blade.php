@extends('layouts.dashboard')

@section('title', 'Player Profile')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('customer.dashboard') }}">Player Panel</a></li><li class="breadcrumb-item active">Player Profile</li></ol></nav>
            <h1 class="h3 mb-0">Player Profile &amp; Security</h1>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card p-4 text-center h-100">
                @if ($user->avatar)
                    <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}" class="mx-auto mb-3 rounded-circle border object-fit-cover" style="width: 88px; height: 88px;">
                @else
                    <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center fw-semibold fs-3" style="width: 88px; height: 88px; background: #ECFDF5; color: #0F7B56;">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                @endif
                <h5 class="mb-1">{{ $user->name }}</h5>
                <p class="small text-muted mb-2">{{ $user->email }}</p>
                <span class="badge badge-active align-self-center mb-3">Free Player Account</span>

                <ul class="list-unstyled text-start small border-top pt-3 mb-0 d-grid gap-2">
                    <li class="d-flex justify-content-between"><span class="text-muted">Phone:</span><strong>{{ $user->phone ?: '—' }}</strong></li>
                    <li class="d-flex justify-content-between"><span class="text-muted">Preferred City:</span><strong>{{ $user->preferred_city ?: 'Any' }}</strong></li>
                    <li class="d-flex justify-content-between"><span class="text-muted">Preferred Sport:</span><strong>{{ $user->preferred_sport ?: 'Any' }}</strong></li>
                    <li class="d-flex justify-content-between"><span class="text-muted">Saved Turfs:</span><strong>{{ $stats['favourites_count'] }}</strong></li>
                    <li class="d-flex justify-content-between"><span class="text-muted">Reviews Posted:</span><strong>{{ $stats['reviews_count'] }}</strong></li>
                    <li class="d-flex justify-content-between"><span class="text-muted">Member Since:</span><strong>{{ $user->created_at?->format('M Y') }}</strong></li>
                </ul>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card p-4">
                <form method="POST" action="{{ route('customer.profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <h6 class="fw-semibold mb-3">Personal Preferences</h6>
                    <div class="row g-3 small mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Name *</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address *</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Preferred City</label>
                            <select name="preferred_city" class="form-select">
                                <option value="">Any City</option>
                                @foreach (['Ahmedabad', 'Mumbai', 'Pune', 'Bengaluru', 'Surat', 'Vadodara'] as $city)
                                    <option value="{{ $city }}" @selected(old('preferred_city', $user->preferred_city) === $city)>{{ $city }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Preferred Sport</label>
                            <select name="preferred_sport" class="form-select">
                                <option value="">Any Sport</option>
                                @foreach (['Box Cricket', 'Football 5v5', 'Football 7v7', 'Badminton', 'Tennis'] as $sp)
                                    <option value="{{ $sp }}" @selected(old('preferred_sport', $user->preferred_sport) === $sp)>{{ $sp }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Player Bio</label>
                            <textarea name="bio" class="form-control" rows="2" placeholder="Weekend box cricket captain & 7v7 midfielder...">{{ old('bio', $user->bio) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Profile Avatar (PNG/JPG max 2MB)</label>
                            <input type="file" name="avatar" class="form-control form-control-sm" accept="image/*">
                        </div>
                    </div>

                    <hr>
                    <h6 class="fw-semibold mb-3">Change Password <span class="text-muted fw-normal small">(Leave blank to keep current password)</span></h6>
                    <div class="row g-3 small mb-4">
                        <div class="col-md-4"><label class="form-label fw-semibold">Current Password</label><input type="password" name="current_password" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">New Password</label><input type="password" name="password" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Confirm Password</label><input type="password" name="password_confirmation" class="form-control"></div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm px-4">Save Player Profile</button>
                </form>
            </div>
        </div>
    </div>
@endsection
