@extends('layouts.dashboard')

@section('title', 'My Turfs & Grounds')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">My Turfs</li></ol></nav>
            <h1 class="h3 mb-0">
                My Registered Turfs
                <span class="badge bg-success bg-opacity-10 text-success fs-6 ms-1">
                    {{ $turfCount }} / {{ $plan ? $plan->formatLimit($plan->max_turfs) : '0' }} Used
                </span>
            </h1>
        </div>
        @if ($turfQuotaReached)
            <a href="{{ route('owner.subscription.index') }}" class="btn btn-warning btn-sm">
                <i class="bi bi-arrow-up-circle me-1"></i>Quota Full — Upgrade Plan
            </a>
        @else
            <a href="{{ route('owner.turfs.wizard.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-magic me-1"></i>Add New Turf (6-Step Wizard)
            </a>
        @endif
    </div>

    <!-- Search & Filters -->
    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('owner.turfs.index') }}" class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search turf name, city, or address...">
            </div>
            <div class="col-md-4">
                <select name="status" class="form-select form-select-sm">
                    <option value="all">All Statuses</option>
                    @foreach (['approved', 'pending', 'draft', 'inactive', 'rejected'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('owner.turfs.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <!-- Turfs Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Turf Name</th>
                        <th>City</th>
                        <th>Sports</th>
                        <th>Base Rate (30m)</th>
                        <th>Grounds / Services</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($turfs as $turf)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $turf->name }}</div>
                                <small class="text-muted">{{ $turf->address ?: 'Address draft' }}</small>
                            </td>
                            <td>{{ $turf->city ?: '—' }}</td>
                            <td>
                                @foreach (($turf->sports ?? []) as $sport)
                                    <span class="sport-badge">{{ $sport }}</span>
                                @endforeach
                            </td>
                            <td class="fw-semibold">
                                ₹{{ number_format((float) $turf->base_rate_30min, 0) }}
                                @if ($turf->open_247)
                                    <div class="small text-success">24×7 Open</div>
                                @endif
                            </td>
                            <td class="small">
                                <strong>{{ $turf->grounds_count }}</strong> ground(s) &bull;
                                <strong>{{ $turf->services_count }}</strong> service(s)
                            </td>
                            <td>
                                <span class="badge badge-{{ $turf->status === 'approved' ? 'approved' : ($turf->status === 'pending' ? 'pending' : ($turf->status === 'draft' ? 'draft' : 'cancelled')) }}">
                                    {{ ucfirst($turf->status) }}
                                </span>
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('owner.turfs.show', $turf) }}" class="btn btn-sm btn-outline-dark">Manage</a>
                                <a href="{{ route('owner.turfs.customize', $turf) }}" class="btn btn-sm btn-outline-success">Customize Page</a>
                                <a href="{{ route('owner.turfs.wizard.edit', $turf) }}" class="btn btn-sm btn-outline-primary">Edit Wizard</a>
                                @if (in_array($turf->status, ['approved', 'inactive'], true))
                                    <form method="POST" action="{{ route('owner.turfs.toggle-status', $turf) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            {{ $turf->status === 'approved' ? 'Pause' : 'Activate' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No turfs found. Click <strong>Add New Turf (6-Step Wizard)</strong> to set up your first venue.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($turfs->hasPages())
            <div class="card-footer">{{ $turfs->links() }}</div>
        @endif
    </div>
@endsection
