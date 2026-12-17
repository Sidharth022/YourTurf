@extends('layouts.dashboard')

@section('title', 'Booking ' . $booking->booking_reference)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item"><a href="{{ route('owner.bookings.index') }}">Bookings</a></li><li class="breadcrumb-item active">{{ $booking->booking_reference }}</li></ol></nav>
            <h1 class="h3 mb-0">{{ $booking->booking_reference }} &mdash; {{ $booking->turf?->name }}</h1>
            <p class="small text-muted mb-0">
                {{ $booking->booking_date?->format('l, d M Y') }} &bull; {{ $booking->timeWindowLabel() }} ({{ $booking->durationLabel() }}) &bull;
                <span class="badge badge-{{ in_array($booking->status, ['confirmed', 'completed'], true) ? 'approved' : ($booking->status === 'cancelled' || $booking->status === 'expired' ? 'cancelled' : 'pending') }}">{{ ucfirst($booking->status) }}</span>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('owner.bookings.calendar', ['date' => $booking->booking_date?->toDateString(), 'turf_id' => $booking->turf_id]) }}" class="btn btn-outline-primary btn-sm">Open on Calendar</a>
            <a href="{{ route('owner.bookings.index') }}" class="btn btn-outline-secondary btn-sm">All Bookings</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <!-- Customer & Session Summary -->
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-person-vcard text-success me-2"></i>Customer &amp; Match Details</div>
                <div class="card-body small row g-3">
                    <div class="col-md-4"><span class="text-muted d-block">Customer Name</span><strong>{{ $booking->customer_name }}</strong></div>
                    <div class="col-md-4"><span class="text-muted d-block">Phone</span><strong>{{ $booking->customer_phone }}</strong></div>
                    <div class="col-md-4"><span class="text-muted d-block">Email</span><strong>{{ $booking->customer_email ?: '—' }}</strong></div>
                    <div class="col-md-4"><span class="text-muted d-block">Sport / Category</span><strong>{{ $booking->sport_name }}</strong></div>
                    <div class="col-md-4"><span class="text-muted d-block">Player Count</span><strong>{{ $booking->player_count }} players</strong></div>
                    <div class="col-md-4"><span class="text-muted d-block">Ground</span><strong>{{ $booking->ground?->name ?? 'Main Venue' }}</strong></div>
                    @if ($booking->notes)
                        <div class="col-12 border-top pt-2"><span class="text-muted d-block">Notes / Remarks</span><span>{{ $booking->notes }}</span></div>
                    @endif
                </div>
            </div>

            <!-- Reserved Slots Breakdown -->
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-clock text-success me-2"></i>Reserved Slots ({{ $booking->slot_count }})</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light"><tr><th>Date</th><th>Slot Window</th><th>Rate Tier</th><th>Status</th><th class="text-end">Price</th></tr></thead>
                        <tbody>
                            @foreach ($booking->slots as $slot)
                                <tr>
                                    <td>{{ $slot->slot_date?->format('d M Y') }}</td>
                                    <td class="fw-semibold">{{ $slot->slot_start_at?->format('g:i A') }} – {{ $slot->slot_end_at?->format('g:i A') }}</td>
                                    <td>{{ $slot->pricing_rule_label ?: 'Standard Rate' }}</td>
                                    <td><span class="badge bg-light text-dark border text-capitalize">{{ $slot->status }}</span></td>
                                    <td class="text-end fw-semibold">₹{{ number_format((float) $slot->rate, 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Add-ons & Payments -->
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><i class="bi bi-bag-check text-success me-2"></i>Selected Add-ons</div>
                        <div class="card-body small">
                            @forelse ($booking->addons as $addon)
                                <div class="d-flex justify-content-between py-1 border-bottom">
                                    <span>{{ $addon->addon_name }} &times; {{ $addon->quantity }}</span>
                                    <strong>₹{{ number_format((float) $addon->total_price, 0) }}</strong>
                                </div>
                            @empty
                                <p class="text-muted mb-0">No paid add-ons included.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><i class="bi bi-receipt text-success me-2"></i>Payment History</div>
                        <div class="card-body small">
                            @forelse ($booking->payments as $pay)
                                <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                                    <div>
                                        <div class="fw-semibold">{{ $pay->payment_reference }}</div>
                                        <div class="text-muted">{{ ucwords(str_replace('_', ' ', $pay->method)) }} &bull; {{ $pay->paid_at?->format('d M, g:i A') }}</div>
                                        @if ($pay->gateway_payment_id)
                                            <div class="text-muted" style="font-size:0.74rem;">Razorpay: <code>{{ $pay->gateway_payment_id }}</code></div>
                                        @endif
                                    </div>
                                    <span class="badge bg-success bg-opacity-10 text-success">₹{{ number_format((float) $pay->amount, 0) }}</span>
                                </div>
                            @empty
                                <p class="text-muted mb-0">No payments captured yet.</p>
                            @endforelse
                            @if ($booking->refunds && $booking->refunds->isNotEmpty())
                                <div class="border-top mt-2 pt-2">
                                    <div class="fw-semibold text-danger mb-1">Refund Records</div>
                                    @foreach ($booking->refunds as $ref)
                                        <div class="d-flex justify-content-between align-items-center py-1">
                                            <div>
                                                <span class="fw-semibold">{{ $ref->refund_reference }}</span>
                                                <span class="badge bg-light text-dark border ms-1">{{ ucfirst($ref->status) }}</span>
                                                @if ($ref->gateway_refund_id)
                                                    <div class="text-muted" style="font-size:0.74rem;"><code>{{ $ref->gateway_refund_id }}</code></div>
                                                @endif
                                            </div>
                                            <span class="text-danger fw-semibold">-₹{{ number_format((float) $ref->amount, 0) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Financial Summary & Actions -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-currency-rupee text-success me-2"></i>Billing Summary</div>
                <div class="card-body small d-grid gap-2">
                    <div class="d-flex justify-content-between"><span class="text-muted">Slots Subtotal:</span><strong>₹{{ number_format((float) $booking->slots_subtotal, 0) }}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Add-ons Total:</span><strong>₹{{ number_format((float) $booking->addons_total, 0) }}</strong></div>
                    @if ((float) $booking->discount_amount > 0)
                        <div class="d-flex justify-content-between text-success"><span>Coupon ({{ $booking->coupon_code }}):</span><strong>-₹{{ number_format((float) $booking->discount_amount, 0) }}</strong></div>
                    @endif
                    <div class="d-flex justify-content-between pt-2 border-top fs-6"><span class="fw-bold">Grand Total:</span><strong>₹{{ number_format((float) $booking->total_amount, 0) }}</strong></div>
                    <div class="d-flex justify-content-between text-success"><span>Paid So Far:</span><strong>₹{{ number_format((float) $booking->paid_amount, 0) }}</strong></div>
                    <div class="d-flex justify-content-between text-danger"><span>Balance Due:</span><strong>₹{{ number_format((float) $booking->balance_amount, 0) }}</strong></div>
                </div>
            </div>

            @if (! in_array($booking->status, ['cancelled', 'expired'], true))
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-check2-square text-success me-2"></i>Manage Status</div>
                    <div class="card-body small d-grid gap-2">
                        @if ($booking->status !== 'confirmed')
                            <form method="POST" action="{{ route('owner.bookings.status', $booking) }}">
                                @csrf
                                <input type="hidden" name="status" value="confirmed">
                                <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-check-lg me-1"></i>Approve &amp; Confirm Booking</button>
                            </form>
                        @endif
                        @if ($booking->status !== 'completed')
                            <form method="POST" action="{{ route('owner.bookings.status', $booking) }}">
                                @csrf
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-flag me-1"></i>Mark Match Completed</button>
                            </form>
                        @endif
                    </div>
                </div>

                @if ((float) $booking->balance_amount > 0)
                    <div class="card mb-4">
                        <div class="card-header"><i class="bi bi-cash-stack text-success me-2"></i>Collect Balance at Turf</div>
                        <form method="POST" action="{{ route('owner.bookings.payment', $booking) }}">
                            @csrf
                            <div class="card-body small d-grid gap-2">
                                <div>
                                    <label class="form-label fw-semibold">Amount (₹)</label>
                                    <input type="number" step="1" name="amount" class="form-control" max="{{ (float) $booking->balance_amount }}" value="{{ (int) $booking->balance_amount }}" required>
                                </div>
                                <div>
                                    <label class="form-label fw-semibold">Method</label>
                                    <select name="method" class="form-select">
                                        <option value="offline_cash">Cash</option>
                                        <option value="offline_upi">Desk UPI QR</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label fw-semibold">Remarks</label>
                                    <input type="text" name="notes" class="form-control" placeholder="Collected at venue reception">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100">Record Payment</button>
                            </div>
                        </form>
                    </div>
                @endif

                <div class="card border-danger border-opacity-25">
                    <div class="card-header text-danger"><i class="bi bi-x-circle me-2"></i>Cancel Booking &amp; Release Slots</div>
                    <form method="POST" action="{{ route('owner.bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking and immediately release all reserved slots?');">
                        @csrf
                        <div class="card-body small d-grid gap-2">
                            <input type="text" name="reason" class="form-control" placeholder="Cancellation reason (optional)">
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">Cancel &amp; Free Slots</button>
                        </div>
                    </form>
                </div>
            @elseif ($booking->cancellation_reason)
                <div class="alert alert-danger small"><strong>Cancelled:</strong> {{ $booking->cancellation_reason }}</div>
            @endif
        </div>
    </div>
@endsection
