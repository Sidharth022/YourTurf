@extends('layouts.frontend')

@section('title', 'Booking Confirmed - ' . $booking->booking_reference)

@section('content')
    <section class="py-5">
        <div class="container" style="max-width:860px;">
            @include('booking.partials.stepper', ['activeStep' => 5])

            <div class="card p-4 p-md-5 text-center mb-4">
                <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center" style="width:64px;height:64px;background:#ECFDF5;color:#10B981;">
                    <i class="bi {{ $booking->status === 'confirmed' ? 'bi-check2-circle' : 'bi-hourglass-split' }} fs-2"></i>
                </div>
                <div class="small text-uppercase fw-semibold text-success mb-1">Booking Reference: {{ $booking->booking_reference }}</div>
                <h1 class="h3 fw-bold mb-2">
                    {{ $booking->status === 'confirmed' ? 'Your Turf Booking Is Confirmed!' : 'Booking Reserved (Pending Verification)' }}
                </h1>
                <p class="text-muted small mb-4">
                    {{ $booking->status === 'confirmed'
                        ? 'Your slots are locked on the venue calendar. Arrive 10 minutes before match time.'
                        : 'Your slots are locked! Complete payment at the venue or await owner approval.' }}
                </p>

                <div class="row g-3 text-start small bg-light border rounded-3 p-3 mb-4">
                    <div class="col-md-6">
                        <div class="text-muted">Venue</div>
                        <div class="fw-bold">{{ $booking->turf?->name }}</div>
                        <div class="text-muted">{{ $booking->turf?->city }}{{ $booking->ground ? ' • ' . $booking->ground->name : '' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted">Date &amp; Slot Window</div>
                        <div class="fw-bold">{{ $booking->booking_date?->format('l, d M Y') }}</div>
                        <div>{{ $booking->timeWindowLabel() }} ({{ $booking->durationLabel() }})</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Sport &amp; Players</div>
                        <div class="fw-semibold">{{ $booking->sport_name }} ({{ $booking->player_count }} players)</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Booking Status</div>
                        <span class="badge bg-success bg-opacity-10 text-success">{{ ucfirst($booking->status) }}</span>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Payment Status</div>
                        <span class="badge bg-light text-dark border">{{ ucwords(str_replace('_', ' ', $booking->payment_status)) }} (Paid ₹{{ number_format((float) $booking->paid_amount, 0) }})</span>
                        @if ((float) $booking->balance_amount > 0)
                            <div class="text-muted mt-1" style="font-size:0.78rem;">Balance Due at Turf: <strong>₹{{ number_format((float) $booking->balance_amount, 0) }}</strong></div>
                        @endif
                        @php $confirmedPay = $booking->payments->where('status', 'paid')->first(); @endphp
                        @if ($confirmedPay?->gateway_payment_id)
                            <div class="text-muted mt-1" style="font-size:0.75rem;">Razorpay ID: <code>{{ $confirmedPay->gateway_payment_id }}</code></div>
                        @endif
                    </div>
                </div>

                @if ($booking->addons->isNotEmpty())
                    <div class="text-start small border rounded-3 p-3 mb-4">
                        <div class="fw-bold mb-2">Selected Add-ons</div>
                        @foreach ($booking->addons as $addon)
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span>{{ $addon->addon_name }} &times; {{ $addon->quantity }}</span>
                                <strong>₹{{ number_format((float) $addon->total_price, 0) }}</strong>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('customer.bookings.show', $booking) }}" class="btn btn-primary">
                        <i class="bi bi-receipt me-1"></i>View Full Booking Details
                    </a>
                    <a href="{{ route('customer.bookings.index') }}" class="btn btn-outline-primary">
                        <i class="bi bi-calendar2-check me-1"></i>My Bookings
                    </a>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary">
                        Return to Website
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
