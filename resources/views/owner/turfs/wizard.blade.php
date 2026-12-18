@extends('layouts.dashboard')

@section('title', $turf->exists ? 'Edit Turf Wizard' : '6-Step Turf Setup Wizard')

@section('content')
    @php
        $weeklyHours = $turf->orderedWeeklyHours();
        $closedDates = $turf->closed_dates ?: [];
        $selectedSports = old('sports', $turf->sports ?? ['Box Cricket', 'Football 5v5']);
        $selectedCategoryIds = collect(old('category_ids', $turf->exists ? $turf->categories->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
        $sportRules = old('sport_rules', $turf->sport_rules ?? []);
        $selectedAmenities = old('amenities', $turf->amenities ?? ['Floodlights', 'Parking', 'Washroom', 'Drinking Water']);
        $allSports = ['Box Cricket', 'Football 5v5', 'Football 7v7', 'Badminton', 'Pickleball', 'Tennis'];
        $allAmenities = ['Floodlights', 'Parking', 'Washroom', 'Drinking Water', 'Changing Room', 'Cafeteria', 'Equipment Rental', 'CCTV Security'];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.turfs.index') }}">My Turfs</a></li><li class="breadcrumb-item active">{{ $turf->exists ? 'Resume / Edit Wizard' : 'Turf Setup Wizard' }}</li></ol></nav>
            <h1 class="h3 mb-0">{{ $turf->exists ? 'Edit Turf: ' . $turf->name : 'Resumable 6-Step Turf Setup Wizard' }}</h1>
        </div>
        <button type="button" id="wizardSaveDraft" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-save me-1"></i>Save Draft to Database
        </button>
    </div>

    <div class="wizard-container card p-4">
        <ul class="wizard-steps">
            <li class="active"><span class="wizard-step-circle">1</span><div class="wizard-step-label">Business</div></li>
            <li><span class="wizard-step-circle">2</span><div class="wizard-step-label">Turf Info</div></li>
            <li><span class="wizard-step-circle">3</span><div class="wizard-step-label">24h Hours</div></li>
            <li><span class="wizard-step-circle">4</span><div class="wizard-step-label">Pricing</div></li>
            <li><span class="wizard-step-circle">5</span><div class="wizard-step-label">Rules</div></li>
            <li><span class="wizard-step-circle">6</span><div class="wizard-step-label">Review</div></li>
        </ul>

        <form id="turfWizardForm"
              method="POST"
              action="{{ route('owner.turfs.wizard.save', $turf->exists ? $turf : null) }}"
              enctype="multipart/form-data"
              data-initial-step="{{ old('wizard_step', $turf->wizard_step ?? 1) }}">
            @csrf
            <input type="hidden" name="wizard_step" id="wizardStepInput" value="{{ old('wizard_step', $turf->wizard_step ?? 1) }}">
            <input type="hidden" name="save_action" id="saveActionInput" value="submit">
            <input type="hidden" name="closed_dates_json" id="closedDatesJson" value="{{ old('closed_dates_json', json_encode($closedDates)) }}">

            <!-- STEP 1: Business Profile -->
            <div class="wizard-panel active">
                <h5 class="mb-3"><i class="bi bi-building text-success me-2"></i>Step 1: Business Information</h5>
                <div class="row g-3 small" data-location-group data-states-url="{{ route('locations.states') }}" data-cities-url="{{ route('locations.cities') }}">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Business Name *</label>
                        <input type="text" name="business_name" class="form-control" value="{{ old('business_name', $owner->business_name) }}" data-step-required required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Contact Email</label>
                        <input type="email" name="business_email" class="form-control" value="{{ old('business_email', $owner->email) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Phone</label>
                        <input type="text" name="business_phone" class="form-control" value="{{ old('business_phone', $owner->phone) }}">
                    </div>
                    @include('partials.location-fields', [
                        'withGroupWrapper' => false,
                        'stateName' => 'business_state',
                        'cityName' => 'business_city',
                        'stateId' => 'wizard_business_state',
                        'cityId' => 'wizard_business_city',
                        'stateValue' => old('business_state', $owner->state),
                        'cityValue' => old('business_city', $owner->city),
                        'labelClass' => 'form-label fw-semibold',
                        'stateColClass' => 'col-md-4',
                        'cityColClass' => 'col-md-4',
                    ])
                    <div class="col-12">
                        <label class="form-label fw-semibold">Registered Business Address</label>
                        <textarea name="business_address" class="form-control" rows="2">{{ old('business_address', $owner->address) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- STEP 2: Turf Details -->
            <div class="wizard-panel">
                <h5 class="mb-3"><i class="bi bi-geo-alt text-success me-2"></i>Step 2: Turf Venue Information</h5>
                <div class="row g-3 small" data-location-group data-states-url="{{ route('locations.states') }}" data-cities-url="{{ route('locations.cities') }}">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Turf Name *</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $turf->name) }}" placeholder="e.g. Bopal Pro Cricket Ground" data-step-required required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Ground Surface *</label>
                        <select name="ground_type" class="form-select">
                            @foreach (['Artificial Grass', 'Natural Grass', 'Hybrid Turf', 'Indoor Court'] as $type)
                                <option value="{{ $type }}" @selected(old('ground_type', $turf->ground_type) === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Player Capacity *</label>
                        <input type="number" name="capacity" class="form-control" value="{{ old('capacity', $turf->capacity ?? 18) }}" min="2" max="200" required>
                    </div>
                    @include('partials.location-fields', [
                        'withGroupWrapper' => false,
                        'stateName' => 'state',
                        'cityName' => 'city',
                        'stateId' => 'wizard_turf_state',
                        'cityId' => 'wizard_turf_city',
                        'stateValue' => old('state', $turf->state ?? $owner->state),
                        'cityValue' => old('city', $turf->city ?? $owner->city),
                        'cityStepRequired' => true,
                        'labelClass' => 'form-label fw-semibold',
                        'stateColClass' => 'col-md-4',
                        'cityColClass' => 'col-md-4',
                    ])
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Pincode</label>
                        <input type="text" name="pincode" class="form-control" value="{{ old('pincode', $turf->pincode) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Venue Street Address *</label>
                        <input type="text" name="address" class="form-control" value="{{ old('address', $turf->address) }}" placeholder="Plot / Street / Landmark" data-step-required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2">{{ old('description', $turf->description) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold d-block">Categories &amp; Sport Player Caps</label>
                        @if (isset($categories) && $categories->isNotEmpty())
                            <div class="d-grid gap-2 mb-2">
                                @foreach ($categories as $cat)
                                    @php
                                        $catChecked = in_array((int) $cat->id, $selectedCategoryIds, true) || in_array($cat->name, $selectedSports, true);
                                        $capVal = is_array($sportRules[$cat->name] ?? null)
                                            ? ($sportRules[$cat->name]['max_players'] ?? $cat->default_max_players)
                                            : ($sportRules[$cat->name] ?? $cat->default_max_players);
                                    @endphp
                                    <div class="d-flex align-items-center justify-content-between border rounded-2 px-2 py-1 bg-light bg-opacity-50">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" name="category_ids[]" id="cat_{{ $cat->id }}" value="{{ $cat->id }}" @checked($catChecked)>
                                            <label class="form-check-label small fw-semibold" for="cat_{{ $cat->id }}">{{ $cat->name }}</label>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <span class="small text-muted">Max players:</span>
                                            <input type="number" name="sport_rules[{{ $cat->name }}]" min="2" max="200" class="form-control form-control-sm" style="width:72px;" value="{{ $capVal }}">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <label class="form-label fw-semibold d-block small text-muted mt-1">Quick Sports Tags</label>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($allSports as $idx => $sport)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="sports[]" id="sp_{{ $idx }}" value="{{ $sport }}" @checked(in_array($sport, $selectedSports, true))>
                                    <label class="form-check-label" for="sp_{{ $idx }}">{{ $sport }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold d-block">Amenities</label>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($allAmenities as $idx => $am)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="amenities[]" id="am_{{ $idx }}" value="{{ $am }}" @checked(in_array($am, $selectedAmenities, true))>
                                    <label class="form-check-label" for="am_{{ $idx }}">{{ $am }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-12 mt-3 pt-3 border-top">
                        <h6 class="fw-bold mb-2">
                            <i class="bi bi-palette text-success me-2"></i>Page Customization (Banner, Logo, Colors, Gallery &amp; Socials)
                        </h6>
                        <p class="small text-muted mb-3">Optional during initial registration — you can update these anytime from <strong>Page Customization</strong>.</p>
                        @include('owner.turfs._customization_fields', ['turf' => $turf, 'owner' => $owner])
                    </div>
                </div>
            </div>

            <!-- STEP 3: Operating Hours (Normal, Overnight & 24x7) -->
            <div class="wizard-panel">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h5 class="mb-0"><i class="bi bi-clock text-success me-2"></i>Step 3: Operating Hours (Normal, Overnight &amp; 24×7)</h5>
                        <span class="badge bg-success bg-opacity-10 text-success mt-1">If Close Time is ≤ Open Time (e.g. 18:00 to 02:00), overnight slots extend automatically past midnight</span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <button type="button" id="copyMondayHoursBtn" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-files me-1"></i>Copy Monday to All
                        </button>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="toggle247" name="open_247" value="1" @checked(old('open_247', $turf->open_247))>
                            <label class="form-check-label small fw-semibold" for="toggle247">Open 24×7</label>
                        </div>
                    </div>
                </div>

                <div class="table-responsive mb-4">
                    <table class="table table-sm table-bordered align-middle small">
                        <thead class="table-light"><tr><th>Day</th><th>Open Time (24h)</th><th>Close Time (24h / Overnight)</th><th>Weekly Holiday</th></tr></thead>
                        <tbody>
                            @foreach ($weeklyHours as $day => $row)
                                @php
                                    $openVal = old("weekly_hours.{$day}.open", $row['open'] ?? '06:00');
                                    $closeVal = old("weekly_hours.{$day}.close", $row['close'] ?? '24:00');
                                    $isClosedDay = ! empty(old("weekly_hours.{$day}.is_closed", $row['is_closed'] ?? false));
                                @endphp
                                <tr data-hours-row="{{ $day }}">
                                    <td class="fw-semibold text-capitalize">{{ $day }}</td>
                                    <td>
                                        <select name="weekly_hours[{{ $day }}][open]" class="form-select form-select-sm operating-time-input open-time" data-day="{{ $day }}">
                                            @foreach (clock_time_options(true, false, $openVal) as $timeVal => $timeLabel)
                                                <option value="{{ $timeVal }}" @selected($openVal === $timeVal)>{{ $timeLabel }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="weekly_hours[{{ $day }}][close]" class="form-select form-select-sm operating-time-input close-time" data-day="{{ $day }}">
                                            @foreach (clock_time_options(false, true, $closeVal) as $timeVal => $timeLabel)
                                                <option value="{{ $timeVal }}" @selected($closeVal === $timeVal)>{{ $timeLabel }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <label class="form-check-label">
                                            <input type="checkbox" name="weekly_hours[{{ $day }}][is_closed]" value="1" class="form-check-input me-1 weekly-closed-toggle" data-day="{{ $day }}" @checked($isClosedDay)>
                                            Closed
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <h6 class="fw-bold small mb-2">Custom Closed Dates (Maintenance / Holidays)</h6>
                <div class="row g-2 mb-2">
                    <div class="col-md-4"><input type="date" id="closedDateInput" class="form-control form-control-sm"></div>
                    <div class="col-md-6"><input type="text" id="closedReasonInput" class="form-control form-control-sm" placeholder="Reason (e.g. Turf Grooming)"></div>
                    <div class="col-md-2"><button type="button" id="addClosedDateBtn" class="btn btn-outline-primary btn-sm w-100">Add Date</button></div>
                </div>
                <table class="table table-sm table-bordered small mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Reason</th><th style="width:90px;">Action</th></tr></thead>
                    <tbody id="closedDatesBody">
                        @foreach ($closedDates as $cd)
                            <tr>
                                <td data-closed-date>{{ $cd['date'] ?? '' }}</td>
                                <td data-closed-reason>{{ $cd['reason'] ?? '' }}</td>
                                <td><button type="button" class="btn btn-sm btn-link text-danger p-0 remove-closed-date">Remove</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <template id="closedDateRowTemplate">
                    <tr><td data-closed-date></td><td data-closed-reason></td><td><button type="button" class="btn btn-sm btn-link text-danger p-0 remove-closed-date">Remove</button></td></tr>
                </template>
            </div>

            <!-- STEP 4: Base, Peak & Weekend Pricing (Normalized Per 30-Min) -->
            <div class="wizard-panel">
                <h5 class="mb-1"><i class="bi bi-currency-rupee text-success me-2"></i>Step 4: Pricing Configuration</h5>
                <p class="small text-muted mb-3">Rates are stored per 30-minute base unit and scale automatically with your configured slot duration (e.g. 1-hr slot = 2× 30-min rate).</p>
                <div class="row g-3 small">
                    <div class="col-md-4"><label class="form-label fw-semibold">Base 30-Min Rate (₹) *</label><input type="number" name="base_rate_30min" class="form-control" value="{{ old('base_rate_30min', (int) ($turf->base_rate_30min ?? 800)) }}" data-step-required required></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Peak Hour 30-Min Rate (₹)</label><input type="number" name="peak_rate_30min" class="form-control" value="{{ old('peak_rate_30min', (int) ($turf->peak_rate_30min ?? 1200)) }}"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Weekend 30-Min Rate (₹)</label><input type="number" name="weekend_rate_30min" class="form-control" value="{{ old('weekend_rate_30min', (int) ($turf->weekend_rate_30min ?? 1000)) }}"></div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Peak Start Time (24h)</label>
                        <select name="peak_start_hour" class="form-select">
                            @foreach (clock_hour_options(0, 23) as $hrVal => $hrLabel)
                                <option value="{{ $hrVal }}" @selected((int) old('peak_start_hour', $turf->peak_start_hour ?? 18) === $hrVal)>{{ $hrLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Peak End Time (24h)</label>
                        <select name="peak_end_hour" class="form-select">
                            @foreach (clock_hour_options(1, 24) as $hrVal => $hrLabel)
                                <option value="{{ $hrVal }}" @selected((int) old('peak_end_hour', $turf->peak_end_hour ?? 22) === $hrVal)>{{ $hrLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Special Offer Discount (%)</label><input type="number" name="special_discount_percent" min="0" max="90" class="form-control" value="{{ old('special_discount_percent', $turf->special_discount_percent ?? 10) }}"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Special Offer Rule Description</label><input type="text" name="special_offer_rule" class="form-control" value="{{ old('special_offer_rule', $turf->special_offer_rule) }}"></div>
                </div>
            </div>

            <!-- STEP 5: Slot Duration, Hold Timer & Cancellation Rules -->
            <div class="wizard-panel">
                <h5 class="mb-3"><i class="bi bi-shield-check text-success me-2"></i>Step 5: Slot Duration, Hold Window &amp; Booking Rules</h5>
                <div class="row g-3 small">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Booking Slot Duration *</label>
                        <select name="slot_interval_minutes" class="form-select">
                            @foreach ([30 => '30 Minutes (e.g. 8:00 AM – 8:30 AM)', 60 => '1 Hour (e.g. 8:00 AM – 9:00 AM)', 90 => '1.5 Hours (e.g. 8:00 AM – 9:30 AM)', 120 => '2 Hours (e.g. 8:00 AM – 10:00 AM)', 180 => '3 Hours (e.g. 8:00 AM – 11:00 AM)'] as $mins => $durLbl)
                                <option value="{{ $mins }}" @selected((int) old('slot_interval_minutes', $turf->slot_interval_minutes ?? 30) === $mins)>{{ $durLbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Minimum Slots Per Booking</label><input type="number" name="min_slots" min="1" max="12" class="form-control" value="{{ old('min_slots', $turf->min_slots ?? 1) }}"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Payment Hold Timeout (Mins)</label><input type="number" name="hold_minutes" min="3" max="30" class="form-control" value="{{ old('hold_minutes', $turf->hold_minutes ?? 10) }}"></div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Default Advance Payment (%)</label>
                        <div class="input-group">
                            <input type="number" name="advance_percent" min="0" max="100" class="form-control" value="{{ old('advance_percent', $turf->advance_percent ?? 50) }}" placeholder="50">
                            <span class="input-group-text">%</span>
                        </div>
                        <div class="form-text">Partial online advance option (0–100%, e.g. 25, 50, 100).</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">On-Arrival Min Deposit (%)</label>
                        <div class="input-group">
                            <input type="number" name="on_arrival_min_percent" min="0" max="100" class="form-control" value="{{ old('on_arrival_min_percent', $turf->on_arrival_min_percent ?? 10) }}" placeholder="10">
                            <span class="input-group-text">%</span>
                        </div>
                        <div class="form-text">Mandatory online token % even when Pay at Turf is chosen (e.g. 10%). Set 0 for ₹0 upfront.</div>
                    </div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Cancellation Cutoff (Hours)</label><input type="number" name="cancellation_hours" class="form-control" value="{{ old('cancellation_hours', $turf->cancellation_hours ?? 4) }}"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Max Advance Booking (Days)</label><input type="number" name="max_advance_days" class="form-control" value="{{ old('max_advance_days', $turf->max_advance_days ?? 30) }}"></div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold d-block">Confirmation Mode</label>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="auto_confirm" id="acYes" value="1" @checked(old('auto_confirm', $turf->auto_confirm ?? true))><label class="form-check-label" for="acYes">Auto-Confirm Immediately</label></div>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="auto_confirm" id="acNo" value="0" @checked(! old('auto_confirm', $turf->auto_confirm ?? true))><label class="form-check-label" for="acNo">Manual Owner Approval</label></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold d-block">Accepted Customer Payment Modes</label>
                        <input type="hidden" name="online_payment_enabled" value="0">
                        <input type="hidden" name="offline_payment_enabled" value="0">
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="online_payment_enabled" id="onPay" value="1" @checked(old('online_payment_enabled', $turf->online_payment_enabled ?? true))><label class="form-check-label" for="onPay">Online (UPI / Card / NetBanking)</label></div>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="offline_payment_enabled" id="offPay" value="1" @checked(old('offline_payment_enabled', $turf->offline_payment_enabled ?? true))><label class="form-check-label" for="offPay">Pay at Turf (Cash / Offline UPI)</label></div>
                    </div>

                    <div class="col-md-6"><label class="form-label fw-semibold">Venue Booking Rules</label><textarea name="booking_rules_text" rows="2" class="form-control" placeholder="Turf studs only, arrive 10 mins prior, non-marking shoes on courts...">{{ old('booking_rules_text', $turf->booking_rules_text) }}</textarea></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Cancellation &amp; Refund Policy</label><textarea name="cancellation_policy" rows="2" class="form-control" placeholder="Free cancellation up to cutoff hours before slot start.">{{ old('cancellation_policy', $turf->cancellation_policy) }}</textarea></div>
                </div>
            </div>

            <!-- STEP 6: Review & Submit -->
            <div class="wizard-panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><i class="bi bi-check2-circle text-success me-2"></i>Step 6: Review &amp; Submit</h5>
                    <span class="badge bg-warning text-dark">Pending Admin Review Upon Submit</span>
                </div>

                <div class="row g-3 small">
                    <div class="col-md-6">
                        <div class="card h-100"><div class="card-header"><i class="bi bi-building me-2 text-success"></i>Business Information</div><div class="card-body d-grid gap-1">
                            <div><strong>Business:</strong> <span data-review="businessName"></span></div>
                            <div><strong>Email:</strong> <span data-review="businessEmail"></span></div>
                            <div><strong>Phone:</strong> <span data-review="businessPhone"></span></div>
                            <div><strong>Location:</strong> <span data-review="businessLocation"></span></div>
                        </div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100"><div class="card-header"><i class="bi bi-geo-alt me-2 text-success"></i>Turf Information</div><div class="card-body d-grid gap-1">
                            <div><strong>Turf Name:</strong> <span data-review="turfName"></span></div>
                            <div><strong>Ground Type:</strong> <span data-review="groundType"></span> (<span data-review="turfCapacity"></span>)</div>
                            <div><strong>Sports:</strong> <span data-review="sports"></span></div>
                            <div><strong>Amenities:</strong> <span data-review="amenities"></span></div>
                        </div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100"><div class="card-header"><i class="bi bi-currency-rupee me-2 text-success"></i>Hours &amp; Pricing</div><div class="card-body d-grid gap-1">
                            <div><strong>Schedule:</strong> <span data-review="operatingMode"></span></div>
                            <div><strong>Base Rate:</strong> <span data-review="baseRate"></span></div>
                            <div><strong>Peak Rate:</strong> <span data-review="peakRate"></span> (<span data-review="peakRange"></span>)</div>
                            <div><strong>Weekend Rate:</strong> <span data-review="weekendRate"></span></div>
                        </div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100"><div class="card-header"><i class="bi bi-shield-check me-2 text-success"></i>Booking Rules</div><div class="card-body d-grid gap-1">
                            <div><strong>Advance Payment:</strong> <span data-review="advancePercent"></span></div>
                            <div><strong>Cancellation Cutoff:</strong> <span data-review="cancellationHours"></span></div>
                            <div><strong>Confirmation Mode:</strong> <span data-review="autoConfirm"></span></div>
                            <div><strong>Max Advance Days:</strong> <span data-review="maxAdvanceDays"></span></div>
                        </div></div>
                    </div>
                </div>
            </div>

            <!-- Wizard Navigation Footer -->
            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                <button type="button" id="wizardPrev" class="btn btn-outline-secondary d-none"><i class="bi bi-arrow-left me-1"></i>Previous</button>
                <div class="ms-auto d-flex gap-2">
                    <button type="button" id="wizardNext" class="btn btn-primary">Next Step <i class="bi bi-arrow-right ms-1"></i></button>
                    <button type="submit" id="wizardSubmit" class="btn btn-success d-none" onclick="document.getElementById('saveActionInput').value='submit';">
                        <i class="bi bi-send-check me-1"></i>{{ $turf->exists ? 'Save & Submit Turf' : 'Create & Submit Turf' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/owner-wizard.js') }}"></script>
@endpush
