@extends('layouts.dashboard')

@section('title', 'Turfs & Approvals')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Turfs &amp; Approvals</li></ol></nav>
            <h1 class="h3 mb-0">Platform Turfs &amp; Admin Approvals</h1>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">All Turfs</div><div class="kpi-value">{{ $counts['all'] }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Pending Approval</div><div class="kpi-value text-warning">{{ $counts['pending'] }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Approved &amp; Live</div><div class="kpi-value text-success">{{ $counts['approved'] }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Rejected / Draft</div><div class="kpi-value text-muted">{{ $counts['rejected'] + $counts['draft'] }}</div></div></div>
    </div>

    <div class="card p-3 mb-4">
        <form action="{{ route('admin.turfs.index') }}" method="GET" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search turf name, city, or owner business...">
            </div>
            <div class="col-md-4">
                <select name="status" class="form-select form-select-sm">
                    <option value="all">All Statuses</option>
                    @foreach (['pending', 'approved', 'rejected', 'inactive', 'draft'] as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('admin.turfs.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Turf</th>
                        <th>Owner</th>
                        <th>City</th>
                        <th>Base 30m</th>
                        <th>Grounds / Bookings</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($turfs as $turf)
                        <tr>
                            <td>
                                <a href="{{ route('admin.turfs.show', $turf) }}" class="fw-semibold text-decoration-none">{{ $turf->name }}</a>
                                <div class="small text-muted">{{ $turf->ground_type }} &bull; {{ $turf->slotDurationLabel() }}</div>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $turf->owner?->business_name ?? '—' }}</div>
                                <div class="small text-muted">{{ $turf->owner?->user?->email }}</div>
                            </td>
                            <td class="small">{{ $turf->city ?: '—' }}</td>
                            <td class="fw-semibold">₹{{ number_format((float) $turf->base_rate_30min, 0) }}</td>
                            <td class="small">{{ $turf->grounds_count }} grounds &bull; {{ $turf->bookings_count }} bookings</td>
                            <td>
                                @php
                                    $badgeCls = match($turf->status) {
                                        'approved' => 'badge-approved',
                                        'pending' => 'badge-pending',
                                        'rejected' => 'badge-cancelled',
                                        default => 'bg-secondary bg-opacity-25 text-dark',
                                    };
                                @endphp
                                <span class="badge {{ $badgeCls }}">{{ ucfirst($turf->status) }}</span>
                                @if ($turf->status === 'rejected' && $turf->rejection_reason)
                                    <div class="small text-danger mt-1" style="max-width:180px;">{{ \Illuminate\Support\Str::limit($turf->rejection_reason, 50) }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.turfs.show', $turf) }}" class="btn btn-sm btn-outline-primary">Inspect</a>
                                    @if ($turf->status !== 'approved')
                                        <form action="{{ route('admin.turfs.approve', $turf) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                        </form>
                                    @endif
                                    @if ($turf->status === 'pending')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $turf->id }}">Reject</button>
                                    @endif
                                </div>

                                @if ($turf->status === 'pending')
                                    <div class="modal fade text-start" id="rejectModal{{ $turf->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <form action="{{ route('admin.turfs.reject', $turf) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="modal-header">
                                                        <h6 class="modal-title fw-bold">Reject Turf: {{ $turf->name }}</h6>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <label class="form-label small fw-semibold">Reason for Rejection *</label>
                                                        <textarea name="rejection_reason" rows="3" class="form-control" placeholder="Explain what the owner needs to update..." required></textarea>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger btn-sm">Confirm Reject</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No turfs found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($turfs->hasPages())
            <div class="card-footer bg-white">{{ $turfs->links() }}</div>
        @endif
    </div>
@endsection
