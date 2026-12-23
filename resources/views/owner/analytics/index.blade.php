@extends('layouts.dashboard')

@section('title', 'Analytics & Reports')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Analytics &amp; Reports</li></ol></nav>
            @if (feature_enabled('leads'))
            <h1 class="h3 mb-0">Owner Analytics, Leads Funnel &amp; Pricing Intelligence</h1>
            @else
            <h1 class="h3 mb-0">Analytics &amp; Reports</h1>
            @endif
        </div>
        <a href="{{ route('owner.analytics.export') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-download me-1"></i>Export CSV Report
        </a>
    </div>

    <!-- Top KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Avg 30-Min Base / Peak</div>
                <div class="kpi-value">₹{{ number_format($summary['avg_base_rate'], 0) }} / ₹{{ number_format($summary['avg_peak_rate'], 0) }}</div>
                <small class="text-muted">{{ $summary['turfs_count'] }} turfs &bull; {{ $summary['grounds_count'] }} grounds</small>
            </div>
        </div>
        @if (feature_enabled('leads'))
        <div class="col-xl-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Lead Conversion Rate</div>
                <div class="kpi-value text-success">{{ $summary['conversion_rate'] }}%</div>
                <small class="text-muted">{{ $summary['total_leads'] }} total leads captured</small>
            </div>
        </div>
        <div class="col-xl-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Pipeline Value (Total)</div>
                <div class="kpi-value text-primary">{{ format_currency($summary['pipeline_value']) }}</div>
                <small class="text-success">Converted: {{ format_currency($summary['converted_value']) }}</small>
            </div>
        </div>
        @else
        <div class="col-xl-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Venue Enquiries</div>
                <div class="kpi-value text-primary">{{ $summary['enquiries_count'] }}</div>
                <a href="{{ route('owner.enquiries.index') }}" class="small fw-semibold">Open enquiries inbox &rarr;</a>
            </div>
        </div>
        <div class="col-xl-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Average Booking Value</div>
                <div class="kpi-value text-success">{{ format_currency(($summary['total_bookings'] ?? 0) > 0 ? $summary['booking_revenue'] / $summary['total_bookings'] : 0) }}</div>
                <small class="text-muted">Paid amount per active booking</small>
            </div>
        </div>
        @endif
        <div class="col-xl-3 col-6">
            <div class="card kpi-card h-100">
                <div class="kpi-label">Slot Bookings &amp; Revenue</div>
                <div class="kpi-value text-success">{{ format_currency($summary['booking_revenue'] ?? 0) }}</div>
                <small class="text-muted">{{ $summary['total_bookings'] ?? 0 }} bookings &bull; {{ $summary['booking_hours'] ?? 0 }} hrs</small>
            </div>
        </div>
    </div>

    <!-- Funnel Chart & Source Breakdown -->
    @if (feature_enabled('leads'))
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card p-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart-fill text-success me-2"></i>Lead Pipeline Stage Distribution</h6>
                <div class="row text-center align-items-end g-2 pt-2">
                    @foreach ($stageBreakdown as $stage => $data)
                        <div class="col">
                            <div class="chart-bar-col">
                                <small class="text-muted mb-1 fw-bold">{{ $data['count'] }}</small>
                                <div class="chart-bar-fill" style="height: {{ max(10, $data['percent']) }}%;"></div>
                            </div>
                            <small class="text-capitalize">{{ $stage }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-pie-chart text-success me-2"></i>Lead Source Attribution</div>
                <div class="table-responsive">
                    <table class="table table-turfsaas mb-0 align-middle">
                        <thead><tr><th>Channel Source</th><th>Leads</th><th>Pipeline Value</th></tr></thead>
                        <tbody>
                            @forelse ($sourceBreakdown as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['source'] }}</td>
                                    <td>{{ $row['count'] }}</td>
                                    <td class="fw-semibold">{{ format_currency($row['value']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">Add leads in CRM to populate channel attribution.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Turf & Services Breakdown -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Turf Capacity &amp; Rate Sheet</div>
                <div class="table-responsive">
                    <table class="table table-turfsaas mb-0 align-middle">
                        <thead><tr><th>Turf</th><th>Grounds</th><th>Base (30m)</th><th>Peak (30m)</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($turfs as $turf)
                                <tr>
                                    <td class="fw-semibold">{{ $turf->name }}</td>
                                    <td>{{ $turf->grounds_count }}</td>
                                    <td>₹{{ number_format((float) $turf->base_rate_30min, 0) }}</td>
                                    <td>₹{{ number_format((float) $turf->peak_rate_30min, 0) }}</td>
                                    <td><span class="badge badge-{{ $turf->status === 'approved' ? 'approved' : 'pending' }}">{{ ucfirst($turf->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No turfs available.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Services Catalog Summary ({{ $summary['published_services'] }} Published)</div>
                <div class="table-responsive">
                    <table class="table table-turfsaas mb-0 align-middle">
                        <thead><tr><th>Service</th><th>Turf</th><th>Duration</th><th>Price</th></tr></thead>
                        <tbody>
                            @forelse ($services as $srv)
                                <tr>
                                    <td class="fw-semibold">{{ $srv->title }}</td>
                                    <td>{{ $srv->turf?->name ?? '—' }}</td>
                                    <td>{{ $srv->duration_minutes }}m</td>
                                    <td class="fw-semibold">{{ format_currency($srv->price) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No services configured yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
