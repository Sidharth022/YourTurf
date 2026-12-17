@extends('layouts.dashboard')

@section('title', 'Booking ' . $booking->booking_reference)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('customer.dashboard') }}">Player Overview</a></li><li class="breadcrumb-item"><a href="{{ route('customer.bookings.index') }}">My Bookings</a></li><li class="breadcrumb-item active">{{ $booking->booking_reference }}</li></ol></nav>
            <h1 class="h3 mb-0">{{ $booking->booking_reference }} &mdash; {{ $booking->turf?->name }}</h1>
            <p class="small text-muted mb-0">{{ $booking->booking_date?->format('l, d M Y') }} &bull; {{ $booking->timeWindowLabel() }} ({{ $booking->durationLabel() }})</p>
        </div>
        <div class="d-flex gap-2">
            @if ($booking->turf && $booking->turf->status === 'approved')
                <form action="{{ route('customer.bookings.repeat', $booking) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-arrow-repeat me-1"></i>Book Again</button>
                </form>
            @endif
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print Receipt</button>
            <a href="{{ route('customer.bookings.index') }}" class="btn btn-outline-primary btn-sm">Back to My Bookings</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-ticket-perforated text-success me-2"></i>Booking Pass &amp; Slot Breakdown</span>
                    <span class="badge badge-{{ in_array($booking->status, ['confirmed', 'completed'], true) ? 'approved' : ($booking->status === 'cancelled' || $booking->status === 'expired' ? 'cancelled' : 'pending') }}">{{ ucfirst($booking->status) }}</span>
                </div>
                <div class="card-body small">
                    <div class="row g-3 mb-3 pb-3 border-bottom">
                        <div class="col-md-4"><span class="text-muted d-block">Venue</span><strong>{{ $booking->turf?->name }}</strong></div>
                        <div class="col-md-4"><span class="text-muted d-block">City &amp; Address</span><strong>{{ $booking->turf?->city }}{{ $booking->ground ? ' • ' . $booking->ground->name : '' }}</strong></div>
                        <div class="col-md-4"><span class="text-muted d-block">Sport &amp; Players</span><strong>{{ $booking->sport_name }} ({{ $booking->player_count }} players)</strong></div>
                    </div>

                    <div class="fw-bold mb-2">Reserved Slots ({{ $booking->slot_count }})</div>
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light"><tr><th>Date</th><th>Timing</th><th>Tier</th><th class="text-end">Price</th></tr></thead>
                        <tbody>
                            @foreach ($booking->slots as $slot)
                                <tr>
                                    <td>{{ $slot->slot_date?->format('d M Y') }}</td>
                                    <td>{{ $slot->slot_start_at?->format('g:i A') }} – {{ $slot->slot_end_at?->format('g:i A') }}</td>
                                    <td>{{ $slot->pricing_rule_label ?: 'Standard' }}</td>
                                    <td class="text-end">₹{{ number_format((float) $slot->rate, 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($booking->addons->isNotEmpty())
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-bag-check text-success me-2"></i>Add-ons Attached</div>
                    <div class="card-body small">
                        @foreach ($booking->addons as $addon)
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span>{{ $addon->addon_name }} &times; {{ $addon->quantity }}</span>
                                <strong>₹{{ number_format((float) $addon->total_price, 0) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-receipt text-success me-2"></i>Payment Breakdown</div>
                <div class="card-body small d-grid gap-2">
                    <div class="d-flex justify-content-between"><span class="text-muted">Slots Charge:</span><strong>₹{{ number_format((float) $booking->slots_subtotal, 0) }}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Add-ons:</span><strong>₹{{ number_format((float) $booking->addons_total, 0) }}</strong></div>
                    @if ((float) $booking->discount_amount > 0)
                        <div class="d-flex justify-content-between text-success"><span>Coupon ({{ $booking->coupon_code }}):</span><strong>-₹{{ number_format((float) $booking->discount_amount, 0) }}</strong></div>
                    @endif
                    <div class="d-flex justify-content-between border-top pt-2 fs-6"><span class="fw-bold">Grand Total:</span><strong>₹{{ number_format((float) $booking->total_amount, 0) }}</strong></div>
                    <div class="d-flex justify-content-between text-success"><span>Amount Paid:</span><strong>₹{{ number_format((float) $booking->paid_amount, 0) }}</strong></div>
                    <div class="d-flex justify-content-between text-danger"><span>Balance Due at Turf:</span><strong>₹{{ number_format((float) $booking->balance_amount, 0) }}</strong></div>
                    @php $paidGatewayTxn = $booking->payments->where('status', 'paid')->first(); @endphp
                    @if ($paidGatewayTxn?->gateway_payment_id)
                        <div class="border-top pt-2 mt-1">
                            <span class="text-muted d-block">Razorpay Payment ID</span>
                            <code>{{ $paidGatewayTxn->gateway_payment_id }}</code>
                        </div>
                    @endif
                    @if ($booking->refunds && $booking->refunds->isNotEmpty())
                        <div class="border-top pt-2 mt-1">
                            <span class="text-muted d-block mb-1">Refund Status</span>
                            @foreach ($booking->refunds as $ref)
                                <div class="d-flex justify-content-between align-items-center py-1">
                                    <span>{{ $ref->refund_reference }} ({{ ucfirst($ref->status) }})</span>
                                    <strong>₹{{ number_format((float) $ref->amount, 0) }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            @if (in_array($booking->status, ['held', 'pending', 'confirmed'], true))
                <div class="card border-danger border-opacity-25">
                    <div class="card-header text-danger"><i class="bi bi-x-circle me-2"></i>Cancel Booking</div>
                    <form method="POST"
                          action="{{ route('customer.bookings.cancel', $booking) }}"
                          data-swal-title="Cancel Turf Booking?"
                          data-swal-confirm="Cancelling will immediately release all reserved slots back to availability."
                          data-swal-confirm-text="Yes, Cancel Booking">
                        @csrf
                        <div class="card-body small d-grid gap-2">
                            <input type="text" name="reason" class="form-control" placeholder="Reason for cancelling (optional)">
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">Cancel Booking</button>
                            <small class="text-muted">Free cancellation cutoff: {{ $booking->turf?->cancellation_hours ?? 4 }} hrs before match.</small>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
