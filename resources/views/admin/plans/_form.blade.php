<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label small fw-semibold">Plan Name *</label>
        <input type="text" name="name" value="{{ old('name', $plan?->name) }}" class="form-control" placeholder="e.g. Growth Services" required>
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-semibold">Slug {{ $plan ? '*' : '(auto if blank)' }}</label>
        <input type="text" name="slug" value="{{ old('slug', $plan?->slug) }}" class="form-control" placeholder="e.g. growth-services" {{ $plan ? 'required' : '' }}>
    </div>
    <div class="col-12">
        <label class="form-label small fw-semibold">Tagline</label>
        <input type="text" name="tagline" value="{{ old('tagline', $plan?->tagline) }}" class="form-control" placeholder="e.g. 1.5% Commission • Multi-Turf (2) + Services (+₹500)">
    </div>
    <div class="col-12">
        <label class="form-label small fw-semibold">Description</label>
        <textarea name="description" class="form-control" rows="2">{{ old('description', $plan?->description) }}</textarea>
    </div>
</div>

<h6 class="fw-bold small text-uppercase text-muted mb-2">Modular Pricing Breakdown (INR ₹)</h6>
<div class="row g-3 mb-3 bg-light p-3 rounded-3 border">
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Owner Base Registration (₹) *</label>
        <input type="number" step="0.01" name="base_registration_price" id="basePriceInput" value="{{ old('base_registration_price', $plan?->base_registration_price ?? 499) }}" class="form-control calc-price" required>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Services Module Add-on (₹) *</label>
        <input type="number" step="0.01" name="services_addon_price" id="servicesPriceInput" value="{{ old('services_addon_price', $plan?->services_addon_price ?? 500) }}" class="form-control calc-price" required>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Analytics &amp; Leads Add-on (₹) *</label>
        <input type="number" step="0.01" name="analytics_leads_addon_price" id="analyticsPriceInput" value="{{ old('analytics_leads_addon_price', $plan?->analytics_leads_addon_price ?? 0) }}" class="form-control calc-price" required>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Final Monthly Price (₹) *</label>
        <input type="number" step="0.01" name="monthly_price" id="monthlyPriceInput" value="{{ old('monthly_price', $plan?->monthly_price ?? 999) }}" class="form-control fw-bold text-success" required>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Final Yearly Price (₹) *</label>
        <input type="number" step="0.01" name="yearly_price" id="yearlyPriceInput" value="{{ old('yearly_price', $plan?->yearly_price ?? 9990) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Trial Days</label>
        <input type="number" name="trial_days" value="{{ old('trial_days', $plan?->trial_days ?? 0) }}" class="form-control" required>
    </div>
</div>

<h6 class="fw-bold small text-uppercase text-muted mb-2">Commission, Checkout Fees &amp; Verification Rules</h6>
<div class="row g-3 mb-3 bg-light p-3 rounded-3 border">
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Owner Verification Fee (₹)</label>
        <input type="number" step="0.01" min="0" name="verification_fee" value="{{ old('verification_fee', $plan?->verification_fee ?? 0) }}" class="form-control">
        <div class="form-text">One-time anti-spam charge on Free plan (e.g. ₹9).</div>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Owner Commission (%)</label>
        <input type="number" step="0.01" min="0" max="50" name="commission_percent" value="{{ old('commission_percent', $plan?->commission_percent ?? 0) }}" class="form-control">
        <div class="form-text">Deducted before crediting Owner Wallet (0% on Pro Scale).</div>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Customer Fee (% / Min ₹)</label>
        <div class="input-group">
            <input type="number" step="0.01" min="0" max="25" name="convenience_fee_percent" value="{{ old('convenience_fee_percent', $plan?->convenience_fee_percent ?? 0) }}" class="form-control" placeholder="%">
            <input type="number" step="0.01" min="0" name="min_convenience_fee" value="{{ old('min_convenience_fee', $plan?->min_convenience_fee ?? 0) }}" class="form-control" placeholder="Min ₹">
        </div>
        <div class="form-text">Platform convenience fee added at checkout.</div>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Min On-Arrival Deposit (%)</label>
        <input type="number" min="0" max="100" name="min_on_arrival_percent" value="{{ old('min_on_arrival_percent', $plan?->min_on_arrival_percent ?? 0) }}" class="form-control">
        <div class="form-text">Floor enforced on Pay-at-Turf (e.g. 20% on Free Starter).</div>
    </div>
    <div class="col-12 d-flex flex-wrap gap-4 pt-1">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_free" value="1" id="planIsFree" {{ old('is_free', $plan?->is_free ?? false) ? 'checked' : '' }}>
            <label class="form-check-label small fw-semibold" for="planIsFree">Free Tier (₹0/mo — Commission &amp; Verification Model)</label>
        </div>
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="auto_approve_turfs" value="1" id="planAutoApprove" {{ old('auto_approve_turfs', $plan?->auto_approve_turfs ?? true) ? 'checked' : '' }}>
            <label class="form-check-label small fw-semibold" for="planAutoApprove">Auto-Publish Verified Owner Turfs</label>
        </div>
    </div>
</div>

<h6 class="fw-bold small text-uppercase text-muted mb-2">Owner Resource Limits (-1 = Unlimited)</h6>
<div class="row g-3 mb-3">
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Max Turfs</label>
        <input type="number" name="max_turfs" value="{{ old('max_turfs', $plan?->max_turfs ?? 1) }}" class="form-control" required>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Max Grounds</label>
        <input type="number" name="max_grounds" value="{{ old('max_grounds', $plan?->max_grounds ?? 1) }}" class="form-control" required>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Max Staff</label>
        <input type="number" name="max_staff" value="{{ old('max_staff', $plan?->max_staff ?? 2) }}" class="form-control" required>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Max Services</label>
        <input type="number" name="max_services" value="{{ old('max_services', $plan?->max_services ?? 0) }}" class="form-control" required>
    </div>
</div>

<h6 class="fw-bold small text-uppercase text-muted mb-2">Module &amp; Feature Flags</h6>
<div class="row g-2 mb-3">
    @php
        $flags = [
            'services_enabled' => 'Services Module (Growth+)',
            'analytics_enabled' => 'Analytics Module (Pro Scale)',
            'leads_enabled' => 'Lead CRM Pipeline (Pro Scale)',
            'custom_forms_enabled' => 'Dynamic Booking Form Builder',
            'coupons_enabled' => 'Promo Coupons',
            'whatsapp_enabled' => 'WhatsApp Cloud API',
            'advanced_reports_enabled' => 'Advanced CSV Revenue Reports',
        ];
    @endphp
    @foreach ($flags as $field => $label)
        <div class="col-md-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" id="flag_{{ $field }}" {{ old($field, $plan?->{$field} ?? false) ? 'checked' : '' }}>
                <label class="form-check-label small" for="flag_{{ $field }}">{{ $label }}</label>
            </div>
        </div>
    @endforeach
</div>

<div class="mb-3">
    <label class="form-label small fw-semibold">Plan Highlights (One bullet per line)</label>
    <textarea name="highlights_text" class="form-control" rows="4" placeholder="Enter one highlight per line">{{ old('highlights_text', $plan && is_array($plan->highlights) ? implode("\n", $plan->highlights) : '') }}</textarea>
</div>

<div class="d-flex gap-4 mb-4">
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" name="is_popular" value="1" id="planPopular" {{ old('is_popular', $plan?->is_popular ?? false) ? 'checked' : '' }}>
        <label class="form-check-label small fw-semibold" for="planPopular">Mark as Recommended / Popular</label>
    </div>
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="planActive" {{ old('is_active', $plan?->is_active ?? true) ? 'checked' : '' }}>
        <label class="form-check-label small fw-semibold" for="planActive">Active &amp; Visible on Signup</label>
    </div>
</div>

@push('scripts')
<script>
    document.querySelectorAll('.calc-price').forEach(function (input) {
        input.addEventListener('input', function () {
            const base = parseFloat(document.getElementById('basePriceInput')?.value || '0');
            const srv = parseFloat(document.getElementById('servicesPriceInput')?.value || '0');
            const ana = parseFloat(document.getElementById('analyticsPriceInput')?.value || '0');
            const total = base + srv + ana;
            const monthly = document.getElementById('monthlyPriceInput');
            const yearly = document.getElementById('yearlyPriceInput');
            if (monthly) monthly.value = total.toFixed(2);
            if (yearly) yearly.value = (total * 10).toFixed(2);
        });
    });
</script>
@endpush
