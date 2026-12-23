@extends('layouts.dashboard')

@section('title', 'Platform Settings')

@section('content')
    <div class="mb-4">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Platform Settings</li></ol></nav>
        <h1 class="h3 mb-0">Platform &amp; Pricing Settings</h1>
    </div>

    <div class="card p-4">
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf
            @method('PUT')

            <ul class="nav nav-tabs mb-4" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#general" type="button">General &amp; Brand</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#contact" type="button">Contact</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#regional" type="button">Regional &amp; Tax</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pricing" type="button">Commission &amp; Booking Fees</button></li>
            </ul>

            <div class="tab-content" style="max-width: 780px;">
                <div class="tab-pane fade show active" id="general">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Site / Platform Name *</label>
                            <input type="text" name="site_name" value="{{ old('site_name', $settings['site_name'] ?? 'TurfSaaS') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Company Name *</label>
                            <input type="text" name="company_name" value="{{ old('company_name', $settings['company_name'] ?? 'SaimanTech') }}" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Tagline</label>
                            <input type="text" name="site_tagline" value="{{ old('site_tagline', $settings['site_tagline'] ?? '') }}" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Footer Text</label>
                            <input type="text" name="footer_text" value="{{ old('footer_text', $settings['footer_text'] ?? '') }}" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="contact">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Support Email</label>
                            <input type="email" name="contact_email" value="{{ old('contact_email', $settings['contact_email'] ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Support Phone</label>
                            <input type="text" name="contact_phone" value="{{ old('contact_phone', $settings['contact_phone'] ?? '') }}" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Office Address</label>
                            <textarea name="office_address" class="form-control" rows="3">{{ old('office_address', $settings['office_address'] ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="regional">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Currency Code *</label>
                            <input type="text" name="currency_code" value="{{ old('currency_code', $settings['currency_code'] ?? 'INR') }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Currency Symbol *</label>
                            <input type="text" name="currency_symbol" value="{{ old('currency_symbol', $settings['currency_symbol'] ?? '₹') }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Timezone *</label>
                            <input type="text" name="timezone" value="{{ old('timezone', $settings['timezone'] ?? 'Asia/Kolkata') }}" class="form-control" required>
                        </div>
                    </div>
                    <hr>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="gst_enabled" value="1" id="gstEnabled" {{ old('gst_enabled', ($settings['gst_enabled'] ?? '0') === '1') ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold" for="gstEnabled">Include GST Details on Invoices</label>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Company GSTIN</label>
                            <input type="text" name="gst_number" value="{{ old('gst_number', $settings['gst_number'] ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">GST Rate (%) *</label>
                            <input type="number" step="0.01" name="gst_percentage" value="{{ old('gst_percentage', $settings['gst_percentage'] ?? 18) }}" class="form-control" required>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="pricing">
                    <div class="alert alert-light border small mb-3">
                        <i class="bi bi-info-circle text-success me-1"></i>
                        Single-Commission Model: Customer signups are <strong>₹0 (Free)</strong> and monthly subscriptions are disabled (₹0/month). Configure the one-time Turf Owner anti-spam verification fee (₹49 default), single online commission, player convenience fee, and minimum pay-at-turf deposit floor below.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Owner Signup Verification Fee (₹) *</label>
                            <input type="number" step="1" min="0" max="5000" name="owner_signup_verification_fee" value="{{ old('owner_signup_verification_fee', $settings['owner_signup_verification_fee'] ?? 49) }}" class="form-control" required>
                            <div class="form-text">One-time anti-spam verification charge collected on Turf Owner signup via Razorpay (default ₹49; set 0 for free owner signup).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Platform Commission on Online Bookings (%) *</label>
                            <input type="number" step="0.01" min="0" max="50" name="platform_commission_percent" value="{{ old('platform_commission_percent', $settings['platform_commission_percent'] ?? 4) }}" class="form-control" required>
                            <div class="form-text">Single commission deducted before crediting Owner Wallet (default 4%).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Player Convenience Fee (%) *</label>
                            <input type="number" step="0.01" min="0" max="20" name="convenience_fee_percent" value="{{ old('convenience_fee_percent', $settings['convenience_fee_percent'] ?? 2.5) }}" class="form-control" required>
                            <div class="form-text">Online checkout gateway service fee (default 2.5%).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Minimum Convenience Fee (₹) *</label>
                            <input type="number" step="0.01" min="0" max="500" name="min_convenience_fee" value="{{ old('min_convenience_fee', $settings['min_convenience_fee'] ?? 25) }}" class="form-control" required>
                            <div class="form-text">Minimum gateway service fee per online transaction when &gt; 0 (default ₹25).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Min On-Arrival Deposit Floor (%) *</label>
                            <input type="number" step="1" min="0" max="100" name="min_on_arrival_percent" value="{{ old('min_on_arrival_percent', $settings['min_on_arrival_percent'] ?? 0) }}" class="form-control" required>
                            <div class="form-text">Platform-wide minimum online token deposit required when Pay at Turf is selected (0 lets owners set their own % per turf).</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save All Settings</button>
            </div>
        </form>
    </div>
@endsection
