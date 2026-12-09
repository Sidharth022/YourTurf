@extends('layouts.dashboard')

@section('title', 'Inspect Turf - ' . $turf->name)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.turfs.index') }}">Turfs</a></li><li class="breadcrumb-item active">{{ $turf->name }}</li></ol></nav>
            <h1 class="h3 mb-0">{{ $turf->name }}</h1>
            <p class="small text-muted mb-0">Owned by <strong>{{ $turf->owner?->business_name }}</strong> &bull; {{ $turf->city }}, {{ $turf->state }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($turf->status !== 'approved')
                <form action="{{ route('admin.turfs.approve', $turf) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check2-circle me-1"></i>Approve &amp; Publish</button>
                </form>
            @else
                <form action="{{ route('admin.turfs.toggle-status', $turf) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-warning btn-sm">Deactivate Listing</button>
                </form>
            @endif
            <a href="{{ route('admin.turfs.index') }}" class="btn btn-outline-secondary btn-sm">Back to Turfs</a>
        </div>
    </div>

    @if ($turf->status === 'rejected' && $turf->rejection_reason)
        <div class="alert alert-danger small"><strong>Rejection Reason:</strong> {{ $turf->rejection_reason }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card p-4 mb-4 small">
                <h6 class="fw-bold mb-3">Venue Overview</h6>
                <div class="row g-3">
                    <div class="col-md-4"><span class="text-muted d-block">Status</span><strong class="text-uppercase">{{ $turf->status }}</strong></div>
                    <div class="col-md-4"><span class="text-muted d-block">Ground Type</span><strong>{{ $turf->ground_type }}</strong></div>
                    <div class="col-md-4"><span class="text-muted d-block">Capacity</span><strong>{{ $turf->capacity }} players</strong></div>
                    <div class="col-md-4"><span class="text-muted d-block">Base 30m Rate</span><strong>₹{{ number_format((float) $turf->base_rate_30min, 0) }}</strong></div>
                    <div class="col-md-4"><span class="text-muted d-block">Peak Rate</span><strong>₹{{ number_format((float) $turf->peak_rate_30min, 0) }}</strong></div>
                    <div class="col-md-4"><span class="text-muted d-block">Slot Interval</span><strong>{{ $turf->slotDurationLabel() }}</strong></div>
                    <div class="col-12"><span class="text-muted d-block">Address</span><span>{{ $turf->address ?: '—' }}</span></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Configured Grounds ({{ $turf->grounds->count() }})</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 small">
                        <thead class="table-light"><tr><th>Name</th><th>Sport</th><th>Capacity</th><th>30-Min Rate</th><th>Active</th></tr></thead>
                        <tbody>
                            @forelse ($turf->grounds as $g)
                                <tr>
                                    <td class="fw-semibold">{{ $g->name }}</td>
                                    <td>{{ $g->sport_type }}</td>
                                    <td>{{ $g->capacity }}</td>
                                    <td>₹{{ number_format((float) $g->slot_rate_30min, 0) }}</td>
                                    <td>{{ $g->is_active ? 'Yes' : 'No' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No grounds added.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card p-4 small mb-4">
                <h6 class="fw-bold mb-2">Owner Details</h6>
                <div><strong>{{ $turf->owner?->business_name }}</strong></div>
                <div class="text-muted">{{ $turf->owner?->user?->name }}</div>
                <div class="text-muted">{{ $turf->owner?->email }}</div>
                <div class="text-muted">{{ $turf->owner?->phone }}</div>
            </div>

            @if ($turf->status !== 'rejected')
                <div class="card p-4 border-danger border-opacity-25">
                    <h6 class="fw-bold text-danger mb-2">Reject / Flag Turf</h6>
                    <form action="{{ route('admin.turfs.reject', $turf) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <textarea name="rejection_reason" rows="3" class="form-control form-control-sm mb-2" placeholder="Specify reason for rejection..." required></textarea>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">Mark Rejected</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
