@extends('layouts.dashboard')

@section('title', 'Booking History & Reports')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item"><a href="{{ route('owner.bookings.index') }}">Bookings</a></li><li class="breadcrumb-item active">Reports</li></ol></nav>
            <h1 class="h3 mb-0">Booking History &amp; Utilization Reports</h1>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('owner.bookings.reports', ['date_from' => $from->toDateString(), 'date_to' => $to->toDateString(), 'export' => 'csv']) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-download me-1"></i>Download CSV
            </a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body small">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3"><label class="form-label fw-semibold">From Date</label><input type="date" name="date_from" class="form-control form-control-sm" value="{{ $from->toDateString() }}"></div>
                <div class="col-md-3"><label class="form-label fw-semibold">To Date</label><input type="date" name="date_to" class="form-control form-control-sm" value="{{ $to->toDateString() }}"></div>
                <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm">Run Report</button></div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6"><div class="card kpi-card h-100"><div class="kpi-label">Active Bookings</div><div class="kpi-value">{{ $summary['total_bookings'] }}</div><small class="text-muted">{{ $summary['online_bookings'] }} online &bull; {{ $summary['manual_bookings'] }} manual</small></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card h-100"><div class="kpi-label">Turf Hours Booked</div><div class="kpi-value text-primary">{{ $summary['total_hours'] }} hrs</div><small class="text-muted">{{ $summary['cancelled_bookings'] }} cancelled</small></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card h-100"><div class="kpi-label">Collected Revenue</div><div class="kpi-value text-success">{{ format_currency($summary['collected_revenue']) }}</div><small class="text-muted">Gross: {{ format_currency($summary['gross_revenue']) }}</small></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card h-100"><div class="kpi-label">Add-ons Revenue</div><div class="kpi-value">{{ format_currency($summary['addons_revenue']) }}</div><small class="text-danger">Pending due: {{ format_currency($summary['pending_balance']) }}</small></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-building text-success me-2"></i>Revenue &amp; Hours by Turf</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light"><tr><th>Turf</th><th>Bookings</th><th>Total Hours</th><th>Gross Value</th><th>Collected</th></tr></thead>
                <tbody>
                    @forelse ($byTurf as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['turf'] }}</td>
                            <td>{{ $row['count'] }}</td>
                            <td>{{ $row['hours'] }} hrs</td>
                            <td>₹{{ number_format($row['revenue'], 0) }}</td>
                            <td class="fw-bold text-success">₹{{ number_format($row['collected'], 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-3 text-muted">No bookings recorded in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
