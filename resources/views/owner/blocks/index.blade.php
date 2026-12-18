@extends('layouts.dashboard')

@section('title', 'Block Dates & Time Slots')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Block Dates &amp; Slots</li></ol></nav>
            <h1 class="h3 mb-0">Turf Unavailability &amp; Slot Blocks</h1>
            <p class="small text-muted mb-0">Manually block dates or specific hours (maintenance, tournaments, holidays) — updates customer booking availability instantly.</p>
        </div>
        <a href="{{ route('owner.bookings.calendar') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-calendar3 me-1"></i>View Calendar</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><i class="bi bi-slash-circle text-danger me-2"></i>Create New Slot Block</div>
                <form method="POST" action="{{ route('owner.blocks.store') }}">
                    @csrf
                    <div class="card-body small d-grid gap-3">
                        <div>
                            <label class="form-label fw-semibold">Turf Venue *</label>
                            <select name="turf_id" class="form-select" required>
                                @foreach ($turfs as $turf)
                                    <option value="{{ $turf->id }}" @selected(request('turf_id') == $turf->id)>{{ $turf->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Date to Block *</label>
                            <input type="date" name="block_date" class="form-control" value="{{ old('block_date', today()->toDateString()) }}" required>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="blockFullDayCheck" name="is_full_day" value="1">
                            <label class="form-check-label fw-semibold" for="blockFullDayCheck">Block Entire Day (24h Closed)</label>
                        </div>
                        <div class="row g-2" id="blockTimeRangeGroup">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Start Time (24h)</label>
                                <select name="start_time" class="form-select">
                                    @foreach (clock_time_options(true, false) as $timeVal => $timeLabel)
                                        <option value="{{ $timeVal }}" @selected(old('start_time', '14:00') === $timeVal)>{{ $timeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">End Time (24h)</label>
                                <select name="end_time" class="form-select">
                                    @foreach (clock_time_options(false, true) as $timeVal => $timeLabel)
                                        <option value="{{ $timeVal }}" @selected(old('end_time', '18:00') === $timeVal)>{{ $timeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Reason / Label *</label>
                            <input type="text" name="reason" class="form-control" placeholder="e.g. Corporate Tournament / Grass Maintenance" value="Turf Maintenance" required>
                        </div>
                        <button type="submit" class="btn btn-danger btn-sm w-100"><i class="bi bi-lock me-1"></i>Block Selected Window</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-list-ul text-success me-2"></i>Active Blocks</span>
                    <form method="GET" class="d-flex gap-2">
                        <select name="turf_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Turfs</option>
                            @foreach ($turfs as $t)
                                <option value="{{ $t->id }}" @selected(request('turf_id') == $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light"><tr><th>Turf</th><th>Date</th><th>Blocked Window</th><th>Reason</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            @forelse ($blocks as $block)
                                <tr>
                                    <td class="fw-semibold">{{ $block->turf?->name }}</td>
                                    <td>{{ $block->block_date?->format('d M Y') }}</td>
                                    <td>
                                        @if ($block->is_full_day)
                                            <span class="badge bg-danger bg-opacity-10 text-danger">Full Day Closed</span>
                                        @else
                                            <span class="badge bg-warning bg-opacity-10 text-dark">{{ $block->starts_at?->format('g:i A') }} – {{ $block->ends_at?->format('g:i A') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $block->reason }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('owner.blocks.destroy', $block) }}" onsubmit="return confirm('Unblock this window and reopen slots?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-success">Unblock</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted">No slot blocks configured. All operating windows follow standard schedules.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($blocks->hasPages())
                    <div class="card-footer">{{ $blocks->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const fullDay = document.getElementById('blockFullDayCheck');
            const timeRange = document.getElementById('blockTimeRangeGroup');
            if (fullDay && timeRange) {
                const sync = () => {
                    timeRange.style.display = fullDay.checked ? 'none' : 'flex';
                };
                fullDay.addEventListener('change', sync);
                sync();
            }
        });
    </script>
@endpush
