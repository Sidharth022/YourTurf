@extends('layouts.frontend')

@section('title', 'Add-ons & Details - ' . $turf->name)

@section('content')
    <section class="py-4">
        <div class="container">
            @include('booking.partials.stepper', ['activeStep' => 3])

            <!-- Hold Timer Banner -->
            <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div class="small">
                    <i class="bi bi-lock-fill text-success me-1"></i>
                    Slots temporarily held for <strong>{{ $turf->name }}</strong> ({{ $booking->timeWindowLabel() }}). Complete checkout before timer expires.
                </div>
                <div class="badge bg-warning bg-opacity-10 text-dark border px-3 py-2">
                    Hold expires in <strong id="holdCountdown" data-expires-at="{{ $booking->hold_expires_at?->toIso8601String() }}" data-expired-url="{{ route('turfs.book', $turf) }}">10:00</strong>
                </div>
            </div>

            <form method="POST"
                  action="{{ route('customer.bookings.checkout.details.save', $booking) }}"
                  id="bookingDetailsForm"
                  data-slots-subtotal="{{ (float) $booking->slots_subtotal }}"
                  data-slot-count="{{ $booking->slot_count }}"
                  data-max-players="{{ $maxPlayers }}">
                @csrf

                <div class="row g-4">
                    <div class="col-lg-8">
                        <!-- Add-ons Section -->
                        <div class="card p-4 mb-4">
                            <h5 class="fw-bold mb-1">Optional Paid Add-ons</h5>
                            <p class="small text-muted mb-3">Attach equipment rentals, floodlights, or match officiating provided by {{ $turf->name }}.</p>

                            @if ($addons->isEmpty())
                                <p class="small text-muted mb-0">No extra add-ons configured for this venue. Proceed to player details below.</p>
                            @else
                                <div class="row g-3">
                                    @foreach ($addons as $addon)
                                        @php $qty = (int) old('addons.' . $addon->id, $selectedAddons[$addon->id] ?? 0); @endphp
                                        <div class="col-md-6">
                                            <div class="border rounded-3 p-3 h-100 d-flex flex-column justify-content-between bg-light bg-opacity-50">
                                                <div>
                                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                                        <span class="fw-semibold">{{ $addon->name }}</span>
                                                        <span class="badge bg-success bg-opacity-10 text-success">₹{{ number_format((float) $addon->price, 0) }}</span>
                                                    </div>
                                                    <div class="small text-muted mb-2">
                                                        {{ ucwords(str_replace('_', ' ', $addon->pricing_type)) }} &bull; Max {{ $addon->max_quantity }}
                                                    </div>
                                                    @if ($addon->description)
                                                        <p class="small text-muted mb-2">{{ $addon->description }}</p>
                                                    @endif
                                                </div>
                                                <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                                    <span class="small text-muted">Quantity</span>
                                                    <div class="input-group input-group-sm" style="width:115px;">
                                                        <button type="button" class="btn btn-outline-secondary addon-step-btn" data-target="addon_qty_{{ $addon->id }}" data-delta="-1">-</button>
                                                        <input type="number"
                                                               name="addons[{{ $addon->id }}]"
                                                               id="addon_qty_{{ $addon->id }}"
                                                               value="{{ $qty }}"
                                                               min="0"
                                                               max="{{ $addon->max_quantity }}"
                                                               data-price="{{ (float) $addon->price }}"
                                                               data-pricing-type="{{ $addon->pricing_type }}"
                                                               class="form-control text-center addon-qty-input">
                                                        <button type="button" class="btn btn-outline-secondary addon-step-btn" data-target="addon_qty_{{ $addon->id }}" data-delta="1">+</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- Customer & Player Details -->
                        <div class="card p-4">
                            <h5 class="fw-bold mb-3">Player &amp; Contact Details</h5>
                            <div class="row g-3 small">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Full Name *</label>
                                    <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name', $booking->customer_name) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Phone Number *</label>
                                    <input type="text" name="customer_phone" class="form-control" value="{{ old('customer_phone', $booking->customer_phone) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Email Address</label>
                                    <input type="email" name="customer_email" class="form-control" value="{{ old('customer_email', $booking->customer_email) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Number of Players (Max {{ $maxPlayers }} for {{ $booking->sport_name }}) *</label>
                                    <input type="number" name="player_count" id="detailPlayerCount" class="form-control" min="1" max="{{ $maxPlayers }}" value="{{ old('player_count', $booking->player_count) }}" required>
                                    <div id="playerCapWarning" class="text-danger mt-1 d-none">Cannot exceed {{ $maxPlayers }} players allowed for {{ $booking->sport_name }}.</div>
                                </div>
                                @if (feature_enabled('coupons'))
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Promo Coupon Code (Optional)</label>
                                    <input type="text" name="coupon_code" class="form-control" value="{{ old('coupon_code', $booking->coupon_code) }}" placeholder="e.g. TURF10">
                                </div>
                                @endif
                                <div class="{{ feature_enabled('coupons') ? 'col-md-6' : 'col-12' }}">
                                    <label class="form-label fw-semibold">Match Notes / Special Request</label>
                                    <input type="text" name="notes" class="form-control" value="{{ old('notes', $booking->notes) }}" placeholder="Optional arrival or pitch note">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Summary Card -->
                    <div class="col-lg-4">
                        <div class="card p-4 sticky-top" style="top:84px;">
                            <div class="small fw-semibold text-uppercase text-muted mb-2">Booking Summary</div>
                            <h6 class="fw-bold mb-1">{{ $turf->name }}</h6>
                            <p class="small text-muted mb-3">{{ $booking->booking_date?->format('D, d M Y') }} &bull; {{ $booking->timeWindowLabel() }} ({{ $booking->durationLabel() }})</p>

                            <div class="small d-grid gap-2 mb-3 pb-3 border-bottom">
                                <div class="d-flex justify-content-between"><span class="text-muted">Reserved Slots ({{ $booking->slot_count }}):</span><strong>₹{{ number_format((float) $booking->slots_subtotal, 0) }}</strong></div>
                                <div class="d-flex justify-content-between"><span class="text-muted">Selected Add-ons:</span><strong>₹<span id="detailAddonsTotal">{{ number_format((float) $booking->addons_total, 0) }}</span></strong></div>
                            </div>

                            <div class="d-flex justify-content-between align-items-baseline mb-3">
                                <span class="fw-semibold">Estimated Total</span>
                                <span class="h4 fw-bold text-success mb-0">₹<span id="detailGrandTotal">{{ number_format((float) $booking->total_amount, 0) }}</span></span>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2">
                                Proceed to Payment <i class="bi bi-arrow-right ms-1"></i>
                            </button>

                            @if ($turf->booking_rules_text || $turf->cancellation_policy)
                                <div class="mt-3 pt-3 border-top small text-muted">
                                    @if ($turf->booking_rules_text)
                                        <div class="mb-2"><strong>Venue Rules:</strong> {{ $turf->booking_rules_text }}</div>
                                    @endif
                                    <div><strong>Cancellation:</strong> {{ $turf->cancellation_policy ?: "Free up to {$turf->cancellation_hours} hours prior to match start." }}</div>
                                    @if ($turf->owner?->slug)
                                        <a href="{{ route('venue.policy', ['owner' => $turf->owner->slug, 'policy' => 'refund-policy', 'venue' => $turf->slug]) }}" target="_blank" rel="noopener" class="d-inline-block mt-1">Read full Refund &amp; Return Policy</a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/booking-flow.js') }}"></script>
@endpush
