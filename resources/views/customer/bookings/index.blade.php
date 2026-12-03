@extends('layouts.dashboard')

@section('title', 'My Bookings')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('customer.dashboard') }}">Player Overview</a></li><li class="breadcrumb-item active">My Bookings</li></ol></nav>
            <h1 class="h3 mb-0">My Turf Bookings</h1>
        </div>
        <a href="{{ route('turfs.index') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-calendar-plus me-1"></i>Book New Turf
        </a>
    </div>

    <ul class="nav nav-pills mb-4 gap-2 small">
        @foreach (['all' => 'All Bookings', 'upcoming' => 'Upcoming', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'held' => 'In Checkout'] as $tKey => $tLabel)
            <li class="nav-item">
                <a class="nav-link {{ $tab === $tKey ? 'active' : 'bg-white border text-dark' }}" href="{{ route('customer.bookings.index', ['tab' => $tKey]) }}">
                    {{ $tLabel }}
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle small">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Venue &amp; Schedule</th>
                        <th>Sport &amp; Add-ons</th>
                        <th>Total / Paid</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td class="fw-bold">{{ $booking->booking_reference }}</td>
                            <td>
                                <div class="fw-semibold">{{ $booking->turf?->name }}</div>
                                <div class="text-muted">{{ $booking->booking_date?->format('d M Y') }} &bull; {{ $booking->timeWindowLabel() }} ({{ $booking->durationLabel() }})</div>
                            </td>
                            <td>
                                <div>{{ $booking->sport_name }} ({{ $booking->player_count }}p)</div>
                                @if ($booking->addons->isNotEmpty())
                                    <div class="text-muted">{{ $booking->addons->pluck('addon_name')->implode(', ') }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold">₹{{ number_format((float) $booking->total_amount, 0) }}</div>
                                <div class="text-muted">Paid: ₹{{ number_format((float) $booking->paid_amount, 0) }}</div>
                            </td>
                            <td>
                                @php
                                    $bBadge = match($booking->status) {
                                        'confirmed', 'completed' => 'approved',
                                        'cancelled', 'expired' => 'cancelled',
                                        default => 'pending',
                                    };
                                @endphp
                                <span class="badge badge-{{ $bBadge }}">{{ ucfirst($booking->status) }}</span>
                            </td>
                            <td class="text-end">
                                @if ($booking->status === 'held' && ! $booking->isHoldExpired())
                                    <a href="{{ route('customer.bookings.checkout.details', $booking) }}" class="btn btn-sm btn-primary me-1">Resume</a>
                                @endif
                                <a href="{{ route('customer.bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                No bookings found in this view. <a href="{{ route('turfs.index') }}">Explore turfs and reserve your next match!</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="card-footer">{{ $bookings->links() }}</div>
        @endif
    </div>
@endsection
