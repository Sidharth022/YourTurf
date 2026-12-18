@extends('layouts.dashboard')

@section('title', 'Bookings List')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Bookings</li></ol></nav>
            <h1 class="h3 mb-0">Turf Slot Bookings</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('owner.bookings.calendar') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-calendar3 me-1"></i>Calendar View</a>
            <a href="{{ route('owner.bookings.reports') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-bar-graph me-1"></i>Reports &amp; CSV</a>
            <a href="{{ route('owner.bookings.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Create Manual Booking</a>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-6"><div class="card kpi-card h-100"><div class="kpi-label">Total Bookings</div><div class="kpi-value">{{ $kpis['total'] }}</div></div></div>
        <div class="col-md-2 col-6"><div class="card kpi-card h-100"><div class="kpi-label">Today</div><div class="kpi-value text-success">{{ $kpis['today'] }}</div></div></div>
        <div class="col-md-2 col-6"><div class="card kpi-card h-100"><div class="kpi-label">Confirmed</div><div class="kpi-value">{{ $kpis['confirmed'] }}</div></div></div>
        <div class="col-md-2 col-6"><div class="card kpi-card h-100"><div class="kpi-label">Pending / Held</div><div class="kpi-value text-warning">{{ $kpis['pending'] }}</div></div></div>
        <div class="col-md-2 col-6"><div class="card kpi-card h-100"><div class="kpi-label">Collected</div><div class="kpi-value text-success">{{ format_currency($kpis['collected']) }}</div></div></div>
        <div class="col-md-2 col-6"><div class="card kpi-card h-100"><div class="kpi-label">Balance Due</div><div class="kpi-value text-primary">{{ format_currency($kpis['balance_due']) }}</div></div></div>
    </div>

    <!-- Filter Bar -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 small align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Ref YT-..., name or phone">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Turf</label>
                    <select name="turf_id" class="form-select form-select-sm">
                        <option value="">All Venues</option>
                        @foreach ($turfs as $t)
                            <option value="{{ $t->id }}" @selected(request('turf_id') == $t->id)>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach (['pending', 'confirmed', 'completed', 'cancelled', 'held'] as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Payment</label>
                    <select name="payment_status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach (['paid', 'partially_paid', 'unpaid', 'pending'] as $pst)
                            <option value="{{ $pst }}" @selected(request('payment_status') === $pst)>{{ ucwords(str_replace('_', ' ', $pst)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bookings Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle small">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Turf &amp; Timings</th>
                        <th>Customer &amp; Sport</th>
                        <th>Total &amp; Add-ons</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td>
                                <div class="fw-bold text-nowrap">{{ $booking->booking_reference }}</div>
                                <span class="badge bg-light text-dark border">{{ ucfirst($booking->booking_type) }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $booking->turf?->name }}</div>
                                <div class="text-muted">{{ $booking->booking_date?->format('d M Y') }} &bull; {{ $booking->timeWindowLabel() }} ({{ $booking->durationLabel() }})</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $booking->customer_name }}</div>
                                <div class="text-muted">{{ $booking->customer_phone }} &bull; {{ $booking->sport_name }} ({{ $booking->player_count }}p)</div>
                            </td>
                            <td>
                                <div class="fw-bold">₹{{ number_format((float) $booking->total_amount, 0) }}</div>
                                @if ($booking->addons->isNotEmpty())
                                    <div class="text-muted">{{ $booking->addons->count() }} add-on(s)</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $booking->payment_status === 'paid' ? 'bg-success bg-opacity-10 text-success' : ($booking->payment_status === 'partially_paid' ? 'bg-info bg-opacity-10 text-dark' : 'bg-warning bg-opacity-10 text-dark') }}">
                                    {{ ucwords(str_replace('_', ' ', $booking->payment_status)) }}
                                </span>
                                @if ((float) $booking->balance_amount > 0 && $booking->status !== 'cancelled')
                                    <div class="text-danger" style="font-size:0.75rem;">Due: ₹{{ number_format((float) $booking->balance_amount, 0) }}</div>
                                @endif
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
                                <a href="{{ route('owner.bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No bookings found for the current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="card-footer">{{ $bookings->links() }}</div>
        @endif
    </div>
@endsection
