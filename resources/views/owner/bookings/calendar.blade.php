@extends('layouts.dashboard')

@section('title', 'Booking Calendar')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item"><a href="{{ route('owner.bookings.index') }}">Bookings</a></li><li class="breadcrumb-item active">Calendar</li></ol></nav>
            <h1 class="h3 mb-0">Interactive Booking Calendar ({{ ucfirst($viewMode) }} View)</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('owner.bookings.create', ['date' => $date->toDateString(), 'turf_id' => $turfId]) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Walk-in Booking</a>
            <a href="{{ route('owner.blocks.index', ['turf_id' => $turfId]) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-slash-circle me-1"></i>Block Slots</a>
        </div>
    </div>

    <!-- Calendar Controls -->
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3 small">
            <div class="btn-group" role="group">
                @foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month'] as $modeKey => $modeLbl)
                    <a href="{{ route('owner.bookings.calendar', ['view' => $modeKey, 'date' => $date->toDateString(), 'turf_id' => $turfId]) }}"
                       class="btn btn-sm {{ $viewMode === $modeKey ? 'btn-primary' : 'btn-outline-primary' }}">
                        {{ $modeLbl }}
                    </a>
                @endforeach
            </div>

            @php
                $prevDate = match($viewMode) {
                    'week' => $date->copy()->subWeek()->toDateString(),
                    'month' => $date->copy()->subMonth()->toDateString(),
                    default => $date->copy()->subDay()->toDateString(),
                };
                $nextDate = match($viewMode) {
                    'week' => $date->copy()->addWeek()->toDateString(),
                    'month' => $date->copy()->addMonth()->toDateString(),
                    default => $date->copy()->addDay()->toDateString(),
                };
            @endphp

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('owner.bookings.calendar', ['view' => $viewMode, 'date' => $prevDate, 'turf_id' => $turfId]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-left"></i></a>
                <strong class="px-2">
                    @if ($viewMode === 'month')
                        {{ $date->format('F Y') }}
                    @elseif ($viewMode === 'week')
                        {{ $date->copy()->startOfWeek()->format('d M') }} – {{ $date->copy()->endOfWeek()->format('d M Y') }}
                    @else
                        {{ $date->format('l, d M Y') }}
                    @endif
                </strong>
                <a href="{{ route('owner.bookings.calendar', ['view' => $viewMode, 'date' => $nextDate, 'turf_id' => $turfId]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-right"></i></a>
                <a href="{{ route('owner.bookings.calendar', ['view' => $viewMode, 'date' => today()->toDateString(), 'turf_id' => $turfId]) }}" class="btn btn-sm btn-light border">Today</a>
            </div>

            <form method="GET" class="d-flex gap-2 align-items-center">
                <input type="hidden" name="view" value="{{ $viewMode }}">
                <input type="date" name="date" class="form-control form-control-sm" value="{{ $date->toDateString() }}" onchange="this.form.submit()">
                <select name="turf_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Venues</option>
                    @foreach ($turfs as $t)
                        <option value="{{ $t->id }}" @selected($turfId == $t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    @if ($viewMode === 'day')
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock text-success me-2"></i>Schedule for {{ $date->format('d M Y') }}</span>
                <span class="badge bg-light text-dark border">{{ $bookings->count() }} Bookings &bull; {{ $blocks->count() }} Blocks</span>
            </div>
            <div class="card-body">
                @if ($blocks->isNotEmpty())
                    <div class="mb-3">
                        <div class="small fw-bold text-danger mb-2">Owner Blocks &amp; Maintenance Windows</div>
                        <div class="d-grid gap-2">
                            @foreach ($blocks as $block)
                                <div class="calendar-block bg-danger bg-opacity-10 border-danger d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>{{ $block->is_full_day ? 'Full Day Closed' : ($block->starts_at?->format('g:i A') . ' – ' . $block->ends_at?->format('g:i A')) }}</strong>
                                        &mdash; {{ $block->turf?->name }} ({{ $block->reason }})
                                    </div>
                                    <a href="{{ route('owner.blocks.index', ['turf_id' => $block->turf_id]) }}" class="btn btn-sm btn-outline-danger">Manage</a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @forelse ($bookings as $booking)
                    <a href="{{ route('owner.bookings.show', $booking) }}" class="text-decoration-none text-dark d-block mb-2">
                        <div class="calendar-block {{ $booking->booking_type === 'manual' ? 'calendar-block-manual' : '' }} d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-bold">{{ $booking->timeWindowLabel() }} <span class="text-muted fw-normal">({{ $booking->durationLabel() }})</span></div>
                                <div class="small text-muted">
                                    <strong>{{ $booking->customer_name }}</strong> ({{ $booking->customer_phone }}) &bull; {{ $booking->turf?->name }} &bull; {{ $booking->sport_name }}
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="fw-bold d-block">₹{{ number_format((float) $booking->total_amount, 0) }}</span>
                                <span class="badge badge-{{ $booking->status === 'confirmed' || $booking->status === 'completed' ? 'approved' : 'pending' }}">{{ ucfirst($booking->status) }}</span>
                                <span class="badge bg-light text-dark border">{{ $booking->booking_reference }}</span>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="text-muted text-center py-4 mb-0">No bookings scheduled on {{ $date->format('d M Y') }}.</p>
                @endforelse
            </div>
        </div>
    @elseif ($viewMode === 'week')
        <div class="row g-3">
            @foreach ($calendarDays as $day)
                @php
                    $dayBookings = $bookings->filter(fn ($b) => $b->starts_at && $b->starts_at->toDateString() === $day->toDateString());
                    $dayBlocks = $blocks->filter(fn ($bl) => $bl->block_date && $bl->block_date->toDateString() === $day->toDateString());
                @endphp
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100 {{ $day->isToday() ? 'border-success' : '' }}">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <a href="{{ route('owner.bookings.calendar', ['view' => 'day', 'date' => $day->toDateString(), 'turf_id' => $turfId]) }}" class="fw-bold text-decoration-none">
                                {{ $day->format('D, d M') }}
                            </a>
                            <span class="badge bg-success bg-opacity-10 text-success">{{ $dayBookings->count() }} booked</span>
                        </div>
                        <div class="card-body small d-grid gap-2">
                            @foreach ($dayBlocks as $bl)
                                <div class="p-2 rounded bg-danger bg-opacity-10 text-danger">
                                    <strong>Blocked:</strong> {{ $bl->is_full_day ? 'Full Day' : ($bl->starts_at?->format('g:i A') . '–' . $bl->ends_at?->format('g:i A')) }}
                                </div>
                            @endforeach
                            @forelse ($dayBookings as $b)
                                <a href="{{ route('owner.bookings.show', $b) }}" class="text-decoration-none text-dark p-2 rounded border d-block bg-light">
                                    <div class="d-flex justify-content-between fw-semibold">
                                        <span>{{ $b->timeWindowLabel() }}</span>
                                        <span class="text-success">₹{{ number_format((float) $b->total_amount, 0) }}</span>
                                    </div>
                                    <div class="text-muted">{{ $b->customer_name }} &bull; {{ $b->turf?->name }}</div>
                                </a>
                            @empty
                                <span class="text-muted">No bookings</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="card">
            <div class="table-responsive">
                <table class="table table-bordered mb-0 small" style="table-layout:fixed;">
                    <thead class="table-light text-center">
                        <tr><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th><th>Sun</th></tr>
                    </thead>
                    <tbody>
                        @foreach (array_chunk($calendarDays, 7) as $weekRow)
                            <tr>
                                @foreach ($weekRow as $day)
                                    @php
                                        $inMonth = $day->month === $date->month;
                                        $dayBookings = $bookings->filter(fn ($b) => $b->starts_at && $b->starts_at->toDateString() === $day->toDateString());
                                        $dayBlocks = $blocks->filter(fn ($bl) => $bl->block_date && $bl->block_date->toDateString() === $day->toDateString());
                                    @endphp
                                    <td class="align-top p-2 {{ $inMonth ? '' : 'bg-light text-muted' }}" style="min-height:110px;height:115px;">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <a href="{{ route('owner.bookings.calendar', ['view' => 'day', 'date' => $day->toDateString(), 'turf_id' => $turfId]) }}"
                                               class="fw-bold text-decoration-none {{ $day->isToday() ? 'badge bg-success text-white' : 'text-dark' }}">
                                                {{ $day->format('j') }}
                                            </a>
                                            @if ($dayBlocks->isNotEmpty())
                                                <span class="badge bg-danger bg-opacity-10 text-danger" style="font-size:0.65rem;">Blocked</span>
                                            @endif
                                        </div>
                                        <div class="d-grid gap-1">
                                            @foreach ($dayBookings->take(3) as $b)
                                                <a href="{{ route('owner.bookings.show', $b) }}" class="badge bg-success bg-opacity-10 text-success text-start text-truncate text-decoration-none fw-normal" title="{{ $b->customer_name }} ({{ $b->timeWindowLabel() }})">
                                                    {{ $b->starts_at?->format('g:i A') }} {{ $b->customer_name }}
                                                </a>
                                            @endforeach
                                            @if ($dayBookings->count() > 3)
                                                <a href="{{ route('owner.bookings.calendar', ['view' => 'day', 'date' => $day->toDateString(), 'turf_id' => $turfId]) }}" class="text-muted text-decoration-none" style="font-size:0.7rem;">+{{ $dayBookings->count() - 3 }} more</a>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
