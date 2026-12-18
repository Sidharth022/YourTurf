@extends('layouts.dashboard')

@section('title', $turf->name . ' — Turf Details & Grounds')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item"><a href="{{ route('owner.turfs.index') }}">My Turfs</a></li><li class="breadcrumb-item active">{{ $turf->name }}</li></ol></nav>
            <h1 class="h3 mb-0">{{ $turf->name }}</h1>
            <p class="small text-muted mb-0">
                {{ $turf->city }}, {{ $turf->state }} &bull; Slug: <code>{{ $turf->slug }}</code> &bull;
                <span class="badge badge-{{ $turf->status === 'approved' ? 'approved' : ($turf->status === 'pending' ? 'pending' : ($turf->status === 'draft' ? 'draft' : 'cancelled')) }}">
                    {{ ucfirst($turf->status) }}
                </span>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('turfs.show', $turf) }}" target="_blank" class="btn btn-outline-success btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i>Preview Microsite
            </a>
            <a href="{{ route('owner.turfs.customize', $turf) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-palette me-1"></i>Page Customization
            </a>
            <a href="{{ route('owner.bookings.create', ['turf_id' => $turf->id]) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-calendar-plus me-1"></i>Walk-in Booking
            </a>
            <a href="{{ route('owner.blocks.index', ['turf_id' => $turf->id]) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-slash-circle me-1"></i>Block Slots
            </a>
            <a href="{{ route('owner.turfs.wizard.edit', $turf) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-pencil-square me-1"></i>Edit Setup Wizard
            </a>
            <form method="POST" action="{{ route('owner.turfs.destroy', $turf) }}" onsubmit="return confirm('Delete turf {{ $turf->name }}?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Delete</button>
            </form>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-info-circle text-success me-2"></i>Venue Booking Configuration</span>
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#paymentRulesModal">
                        <i class="bi bi-percent me-1"></i>Edit Payment %
                    </button>
                </div>
                <div class="card-body small d-grid gap-2">
                    <div class="d-flex justify-content-between"><span class="text-muted">Ground Type:</span><strong>{{ $turf->ground_type }} ({{ $turf->capacity }} players)</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Configured Slot Duration:</span><strong class="text-success">{{ $turf->slotDurationLabel() }}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Min Booking:</span><strong>{{ $turf->min_slots }} slot(s) ({{ \App\Models\Turf::formatMinutesLabel(max($turf->slotIntervalMinutes(), (int) ($turf->min_booking_minutes ?: ($turf->min_slots * $turf->slotIntervalMinutes())))) }})</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Checkout Hold Timeout:</span><strong>{{ $turf->hold_minutes ?: 10 }} mins</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Base Rate (per 30m unit):</span><strong>₹{{ number_format((float) $turf->base_rate_30min, 0) }}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Peak Rate ({{ sprintf('%02d:00–%02d:00', $turf->peak_start_hour, $turf->peak_end_hour) }}):</span><strong>₹{{ number_format((float) $turf->peak_rate_30min, 0) }}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Weekend Rate:</span><strong>₹{{ number_format((float) $turf->weekend_rate_30min, 0) }}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Default Advance Payment:</span><strong>{{ $turf->advance_percent }}%</strong></div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">On-Arrival Min Deposit:</span>
                        <strong class="{{ $turf->onArrivalMinPercent() > 0 ? 'text-success' : '' }}">
                            {{ $turf->onArrivalMinPercent() }}% {{ $turf->onArrivalMinPercent() > 0 ? '(Required online before booking)' : '(Optional / ₹0 upfront)' }}
                        </strong>
                    </div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Cancellation Cutoff:</span><strong>{{ $turf->cancellation_hours }} hours</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Confirmation Mode:</span><strong>{{ $turf->auto_confirm ? 'Auto-Confirm' : 'Manual Approval' }}</strong></div>
                    @if ($turf->categories->isNotEmpty())
                        <div class="pt-2 border-top">
                            <span class="text-muted d-block mb-1">Categories &amp; Max Players:</span>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach ($turf->categories as $cat)
                                    <span class="badge bg-success bg-opacity-10 text-success border">{{ $cat->name }} (max {{ $turf->maxPlayersForSport($cat->name, $cat) }})</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if ($turf->amenities)
                        <div class="pt-2 border-top">
                            <span class="text-muted d-block mb-1">Amenities:</span>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach ($turf->amenities as $am)
                                    <span class="amenity-badge">{{ $am }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>
                        <i class="bi bi-aspect-ratio text-success me-2"></i>
                        Grounds / Courts ({{ $groundCount }} / {{ $plan ? $plan->formatLimit($plan->max_grounds) : '0' }} Plan Limit)
                    </span>
                    @unless ($groundQuotaReached)
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addGroundModal">
                            <i class="bi bi-plus-circle me-1"></i>Add Ground
                        </button>
                    @else
                        <a href="{{ route('owner.subscription.index') }}" class="btn btn-warning btn-sm">Upgrade for More Grounds</a>
                    @endunless
                </div>
                <div class="table-responsive">
                    <table class="table table-turfsaas mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Ground Name</th>
                                <th>Sport</th>
                                <th>Capacity</th>
                                <th>Rate (30m)</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($turf->grounds as $ground)
                                <tr>
                                    <td>
                                        <div class="fw-bold">{{ $ground->name }}</div>
                                        <small class="text-muted">{{ $ground->surface_type }} {{ $ground->size_label ? '• ' . $ground->size_label : '' }}</small>
                                    </td>
                                    <td><span class="sport-badge">{{ $ground->sport_type }}</span></td>
                                    <td>{{ $ground->capacity }}</td>
                                    <td>₹{{ number_format((float) $ground->slot_rate_30min, 0) }}</td>
                                    <td><span class="badge badge-{{ $ground->is_active ? 'active' : 'draft' }}">{{ $ground->is_active ? 'Active' : 'Inactive' }}</span></td>
                                    <td class="text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editGroundModal{{ $ground->id }}">Edit</button>
                                        <form method="POST" action="{{ route('owner.turfs.grounds.destroy', [$turf, $ground]) }}" class="d-inline" onsubmit="return confirm('Delete ground {{ $ground->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No grounds created yet for this turf.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Time-Range Pricing Rules & Add-ons Summary -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-sliders text-success me-2"></i>Time-Range Pricing Rules ({{ $turf->pricingRules->count() }})</span>
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPricingRuleModal">
                        <i class="bi bi-plus-lg me-1"></i>Add Time Rule
                    </button>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light"><tr><th>Rule</th><th>Day Scope</th><th>Window</th><th>30m Unit Rate</th><th>Priority</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($turf->pricingRules as $rule)
                                <tr>
                                    <td class="fw-semibold">{{ $rule->name }}</td>
                                    <td class="text-capitalize">{{ $rule->day_type }}</td>
                                    <td>{{ $rule->start_time }} – {{ $rule->end_time }}</td>
                                    <td class="fw-bold text-success">₹{{ number_format((float) $rule->rate_30min, 0) }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $rule->priority }}</span></td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('owner.turfs.pricing-rules.destroy', [$turf, $rule]) }}" onsubmit="return confirm('Delete pricing rule?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">No custom time-range rules yet. Base/Peak/Weekend rates apply automatically.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bag-plus text-success me-2"></i>Available Add-ons ({{ ($addons ?? collect())->count() }})</span>
                    <a href="{{ route('owner.addons.index') }}" class="btn btn-outline-primary btn-sm">Manage Add-ons</a>
                </div>
                <div class="card-body small">
                    @forelse (($addons ?? collect()) as $addon)
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <div>
                                <div class="fw-semibold">{{ $addon->name }}</div>
                                <div class="text-muted">{{ ucfirst(str_replace('_', ' ', $addon->pricing_type)) }} &bull; Max {{ $addon->max_quantity }}</div>
                            </div>
                            <span class="fw-bold text-success">₹{{ number_format((float) $addon->price, 0) }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No add-ons linked yet. Add Cricket Kits, Footballs or Floodlight upgrades from <a href="{{ route('owner.addons.index') }}">Paid Add-ons</a>.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Dynamic Owner-Configured Slot Grid Preview -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock text-success me-2"></i>Tomorrow's Live {{ ucfirst($turf->slotDurationLabel()) }} Slot Grid Preview</span>
            <span class="badge bg-success bg-opacity-10 text-success">{{ count($previewSlots) }} Slots ({{ $turf->slotDurationLabel() }} each)</span>
        </div>
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 small">
                @foreach ($previewSlots as $slot)
                    <div class="border rounded-2 px-2 py-1 bg-light">
                        <div class="fw-semibold">{{ $slot['label'] }}</div>
                        <div class="text-muted" style="font-size:0.74rem;">₹{{ number_format((float) ($slot['rate'] ?? 0), 0) }} &bull; {{ $slot['rate_tier'] ?? 'Standard' }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Microsite Brand Summary & Visitor Inquiries -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-envelope-paper text-success me-2"></i>Microsite Contact Enquiries ({{ $turf->inquiries->count() }})</span>
            <a href="{{ route('owner.turfs.customize', $turf) }}" class="btn btn-sm btn-outline-primary">Edit Page Customization</a>
        </div>
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle small">
                <thead><tr><th>Visitor</th><th>Contact</th><th>Message</th><th>Received</th></tr></thead>
                <tbody>
                    @forelse ($turf->inquiries as $inq)
                        <tr>
                            <td class="fw-semibold">{{ $inq->name }}</td>
                            <td>
                                <div>{{ $inq->email }}</div>
                                @if ($inq->phone)<small class="text-muted">{{ $inq->phone }}</small>@endif
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($inq->message, 90) }}</td>
                            <td class="text-muted">{{ $inq->created_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-3 text-muted">No microsite enquiries yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Pricing Rule Modal -->
    <div class="modal fade" id="addPricingRuleModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Time-Range Pricing Rule</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('owner.turfs.pricing-rules.store', $turf) }}">
                    @csrf
                    <div class="modal-body small row g-2">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Rule Name *</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Prime Evening Lights" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Day Type *</label>
                            <select name="day_type" class="form-select">
                                <option value="all">All Days</option>
                                <option value="weekday">Weekdays (Mon–Fri)</option>
                                <option value="weekend">Weekends (Sat–Sun)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Priority (Higher Wins)</label>
                            <input type="number" name="priority" class="form-control" value="20" min="1" max="999">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Start Time (24h) *</label>
                            <select name="start_time" class="form-select" required>
                                @foreach (clock_time_options(true, false) as $timeVal => $timeLabel)
                                    <option value="{{ $timeVal }}" @selected(old('start_time', '18:00') === $timeVal)>{{ $timeLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">End Time (24h) *</label>
                            <select name="end_time" class="form-select" required>
                                @foreach (clock_time_options(false, true) as $timeVal => $timeLabel)
                                    <option value="{{ $timeVal }}" @selected(old('end_time', '23:00') === $timeVal)>{{ $timeLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Rate / 30m (₹) *</label>
                            <input type="number" name="rate_30min" class="form-control" value="1400" min="0" required>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Rule</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Ground Modal -->
    <div class="modal fade" id="addGroundModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Ground / Court</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('owner.turfs.grounds.store', $turf) }}">
                    @csrf
                    <div class="modal-body small row g-2">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Ground Name *</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Court B — 5v5 Arena" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Sport Type *</label>
                            <input type="text" name="sport_type" class="form-control" value="Box Cricket" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Surface Type *</label>
                            <input type="text" name="surface_type" class="form-control" value="{{ $turf->ground_type }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Dimensions</label>
                            <input type="text" name="size_label" class="form-control" placeholder="100×60 ft">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Capacity *</label>
                            <input type="number" name="capacity" class="form-control" value="14" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">30-Min Rate (₹) *</label>
                            <input type="number" name="slot_rate_30min" class="form-control" value="{{ (int) $turf->base_rate_30min }}" required>
                        </div>
                        <div class="col-12 mt-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addGroundActive" checked>
                                <label class="form-check-label fw-semibold" for="addGroundActive">Active</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Add Ground</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Ground Modals -->
    @foreach ($turf->grounds as $ground)
        <div class="modal fade" id="editGroundModal{{ $ground->id }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Edit Ground — {{ $ground->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form method="POST" action="{{ route('owner.turfs.grounds.update', [$turf, $ground]) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-body small row g-2">
                            <div class="col-12"><label class="form-label fw-semibold">Ground Name *</label><input type="text" name="name" class="form-control" value="{{ $ground->name }}" required></div>
                            <div class="col-md-6"><label class="form-label fw-semibold">Sport Type *</label><input type="text" name="sport_type" class="form-control" value="{{ $ground->sport_type }}" required></div>
                            <div class="col-md-6"><label class="form-label fw-semibold">Surface Type *</label><input type="text" name="surface_type" class="form-control" value="{{ $ground->surface_type }}" required></div>
                            <div class="col-md-4"><label class="form-label fw-semibold">Dimensions</label><input type="text" name="size_label" class="form-control" value="{{ $ground->size_label }}"></div>
                            <div class="col-md-4"><label class="form-label fw-semibold">Capacity *</label><input type="number" name="capacity" class="form-control" value="{{ $ground->capacity }}" required></div>
                            <div class="col-md-4"><label class="form-label fw-semibold">30-Min Rate (₹) *</label><input type="number" name="slot_rate_30min" class="form-control" value="{{ (int) $ground->slot_rate_30min }}" required></div>
                            <div class="col-12 mt-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editGroundActive{{ $ground->id }}" @checked($ground->is_active)>
                                    <label class="form-check-label fw-semibold" for="editGroundActive{{ $ground->id }}">Active</label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm">Update Ground</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    <!-- Payment Percentage Rules Modal -->
    <div class="modal fade" id="paymentRulesModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Booking Payment &amp; On-Arrival % Rules</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('owner.turfs.payment-rules.update', $turf) }}">
                    @csrf
                    @method('PATCH')
                    <div class="modal-body small row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Default Advance Payment (%)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="advance_percent" min="0" max="100" class="form-control" value="{{ (int) $turf->advance_percent }}" required>
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">On-Arrival Min Deposit (%)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="on_arrival_min_percent" min="0" max="100" class="form-control" value="{{ $turf->onArrivalMinPercent() }}" required>
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="alert alert-light border mb-0">
                                If <strong>On-Arrival Min Deposit</strong> is e.g. <strong>10%</strong>, customers choosing <em>Pay at Turf (Cash)</em> must pay 10% online first before the booking creates and locks the slots.
                            </div>
                        </div>
                        <div class="col-12">
                            <input type="hidden" name="online_payment_enabled" value="0">
                            <input type="hidden" name="offline_payment_enabled" value="0">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="online_payment_enabled" value="1" id="modalOnlinePay" @checked($turf->online_payment_enabled)>
                                <label class="form-check-label fw-semibold" for="modalOnlinePay">Allow Online Payment (UPI / Card / NetBanking)</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="offline_payment_enabled" value="1" id="modalOfflinePay" @checked($turf->offline_payment_enabled)>
                                <label class="form-check-label fw-semibold" for="modalOfflinePay">Allow Pay on Arrival (Cash / Turf QR)</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Payment Rules</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
