@extends('layouts.dashboard')

@section('title', 'Activity Logs')

@section('content')
    <div class="mb-4">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Activity Logs</li></ol></nav>
        <h1 class="h3 mb-0">System Audit &amp; Activity Logs</h1>
    </div>

    <div class="card p-3 mb-4">
        <form action="{{ route('admin.activity-logs.index') }}" method="GET" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search action, description, user or IP...">
            </div>
            <div class="col-md-4">
                <select name="action_group" class="form-select form-select-sm">
                    <option value="all">All Action Groups</option>
                    <option value="user" {{ request('action_group') === 'user' ? 'selected' : '' }}>Auth / User Events</option>
                    <option value="admin" {{ request('action_group') === 'admin' ? 'selected' : '' }}>Admin Governance</option>
                    <option value="subscription" {{ request('action_group') === 'subscription' ? 'selected' : '' }}>Subscriptions &amp; Payments</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Timestamp (24h)</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="small text-muted text-nowrap">{{ $log->created_at?->format('d M Y, H:i:s') }}</td>
                            <td class="fw-semibold">{{ $log->user?->name ?? 'System' }}</td>
                            <td><span class="badge bg-secondary">{{ $log->action }}</span></td>
                            <td class="small">{{ $log->description }}</td>
                            <td class="small text-muted">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No activity logs found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer bg-white">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
