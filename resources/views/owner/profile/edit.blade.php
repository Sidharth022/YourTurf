@extends('layouts.dashboard')

@section('title', 'Business Profile')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Business Profile</li></ol></nav>
            <h1 class="h3 mb-0">Owner Business Profile &amp; Branding</h1>
        </div>
        <a href="{{ route('profile.edit') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-key me-1"></i>Change Login Password</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card p-4 text-center h-100">
                @if ($owner->logo)
                    <img src="{{ asset('storage/' . $owner->logo) }}" alt="Business Logo" class="mx-auto mb-3 rounded-circle border object-fit-cover" style="width:92px;height:92px;">
                @else
                    <div class="mx-auto mb-3 rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold fs-2" style="width:88px;height:88px;">
                        {{ strtoupper(substr($owner->business_name, 0, 2)) }}
                    </div>
                @endif
                <h5 class="mb-1">{{ $owner->business_name }}</h5>
                <p class="small text-muted mb-2"><code>{{ $owner->slug }}</code></p>
                <span class="badge bg-success align-self-center mb-3">
                    Free Owner Account &bull; {{ rtrim(rtrim(number_format((float) setting('platform_commission_percent', 4), 2), '0'), '.') }}% Commission
                </span>
                <ul class="list-unstyled text-start small border-top pt-3 mb-0 d-grid gap-2">
                    <li class="d-flex justify-content-between"><span class="text-muted">Owner Name:</span><strong>{{ $owner->user?->name }}</strong></li>
                    <li class="d-flex justify-content-between"><span class="text-muted">Business Email:</span><strong>{{ $owner->email }}</strong></li>
                    <li class="d-flex justify-content-between"><span class="text-muted">Phone:</span><strong>{{ $owner->phone ?: '—' }}</strong></li>
                    <li class="d-flex justify-content-between"><span class="text-muted">City / State:</span><strong>{{ trim(($owner->city ?? '') . ', ' . ($owner->state ?? ''), ', ') ?: '—' }}</strong></li>
                    <li class="d-flex justify-content-between"><span class="text-muted">GSTIN:</span><strong>{{ $owner->gst_number ?: '—' }}</strong></li>
                </ul>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-building text-success me-2"></i>Edit Business Details</h5>
                <form method="POST" action="{{ route('owner.profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Business Name *</label>
                            <input type="text" name="business_name" class="form-control" value="{{ old('business_name', $owner->business_name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Business Email *</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $owner->email) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Phone *</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $owner->phone) }}" required>
                        </div>
                        <div class="col-md-8" data-location-group data-states-url="{{ route('locations.states') }}" data-cities-url="{{ route('locations.cities') }}">
                            <div class="row g-3">
                                @include('partials.location-fields', [
                                    'withGroupWrapper' => false,
                                    'stateName' => 'state',
                                    'cityName' => 'city',
                                    'stateValue' => old('state', $owner->state),
                                    'cityValue' => old('city', $owner->city),
                                    'labelClass' => 'form-label fw-semibold',
                                    'stateColClass' => 'col-md-6',
                                    'cityColClass' => 'col-md-6',
                                ])
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">GST Number</label>
                            <input type="text" name="gst_number" class="form-control" value="{{ old('gst_number', $owner->gst_number) }}" placeholder="e.g. 24AABCG1234F1Z5">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Website URL</label>
                            <input type="url" name="website" class="form-control" value="{{ old('website', $owner->website) }}" placeholder="https://...">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Registered Address</label>
                            <textarea name="address" class="form-control" rows="2">{{ old('address', $owner->address) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">About Business</label>
                            <textarea name="bio" class="form-control" rows="2">{{ old('bio', $owner->bio) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Brand Logo (PNG/JPG max 2MB)</label>
                            <input type="file" name="logo" class="form-control form-control-sm" accept="image/*">
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary btn-sm px-4">
                            <i class="bi bi-check-lg me-1"></i>Save Business Profile
                        </button>
                    </div>
                </form>
            </div>

            <!-- Mobile OTP Verification (Unlocks Auto-Publish & Protects Free Accounts) -->
            <div class="card p-4 mt-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h5 class="fw-bold mb-0"><i class="bi bi-phone-vibrate text-success me-2"></i>Mobile Verification (Auto-Publish Gate)</h5>
                        <p class="small text-muted mb-0">Verify your business mobile number once to unlock instant auto-publish on new turfs.</p>
                    </div>
                    @if ($owner->phone_verified_at)
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                            <i class="bi bi-patch-check-fill me-1"></i>Verified ({{ $owner->phone_verified_at->format('d M Y') }})
                        </span>
                    @else
                        <span class="badge bg-warning text-dark">Unverified</span>
                    @endif
                </div>
                <div class="row g-3 small align-items-end">
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('owner.profile.phone-otp.send') }}">
                            @csrf
                            <label class="form-label fw-semibold">Mobile Number</label>
                            <div class="input-group">
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $owner->phone) }}" placeholder="10-digit mobile" required>
                                <button type="submit" class="btn btn-outline-primary">Send OTP</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('owner.profile.phone-otp.verify') }}">
                            @csrf
                            <label class="form-label fw-semibold">Enter 6-Digit Mobile OTP</label>
                            <div class="input-group">
                                <input type="text" name="otp" class="form-control" maxlength="6" placeholder="123456" required>
                                <button type="submit" class="btn btn-success">Verify Mobile</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
