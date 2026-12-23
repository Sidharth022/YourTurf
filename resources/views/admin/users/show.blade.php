@extends('layouts.dashboard')

@section('title', 'User Details: ' . $user->name)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li><li class="breadcrumb-item active">{{ $user->name }}</li></ol></nav>
            <h1 class="h3 mb-0">{{ $user->name }}</h1>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit User</a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card p-4 text-center">
                <div class="mx-auto mb-3 rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold fs-2" style="width:82px;height:82px;">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <h5 class="mb-1">{{ $user->name }}</h5>
                <p class="small text-muted mb-2">{{ $user->email }}</p>
                <div class="d-flex justify-content-center gap-2 mb-3">
                    <span class="badge bg-dark">{{ ucfirst($user->role) }}</span>
                    <span class="badge {{ $user->is_active ? 'badge-active' : 'badge-suspended' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
                <ul class="list-unstyled text-start small border-top pt-3 mb-0 d-grid gap-2">
                    <li class="d-flex justify-content-between"><span class="text-muted">Phone:</span><strong>{{ $user->phone ?: '—' }}</strong></li>
                    <li class="d-flex justify-content-between"><span class="text-muted">Joined:</span><strong>{{ $user->created_at?->format('d M Y') }}</strong></li>
                    @if ($user->owner)
                        <li class="d-flex justify-content-between"><span class="text-muted">Business:</span><strong>{{ $user->owner->business_name }}</strong></li>
                        <li class="d-flex justify-content-between"><span class="text-muted">Tenant Status:</span><strong>{{ ucfirst($user->owner->status) }}</strong></li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="col-lg-8">
            @if ($user->owner)
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Owner Workspace &amp; Payout Status</span>
                        <a href="{{ route('admin.payouts.index') }}" class="btn btn-outline-primary btn-sm">View Payouts</a>
                    </div>
                    <div class="card-body small">
                        <div class="row g-3">
                            <div class="col-md-3 col-6">
                                <div class="text-muted">Registered Turfs</div>
                                <div class="fw-bold fs-5">{{ $user->owner->turfs()->count() }}</div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="text-muted">Total Bookings</div>
                                <div class="fw-bold fs-5">{{ $user->owner->bookings()->count() }}</div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="text-muted">Available Wallet</div>
                                <div class="fw-bold fs-5 text-success">{{ format_currency($user->owner->availableBalance()) }}</div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="text-muted">Verification &amp; KYC</div>
                                <span class="badge {{ $user->owner->phone_verified_at ? 'badge-active' : 'badge-pending' }}">
                                    {{ $user->owner->phone_verified_at ? 'Mobile Verified' : 'Mobile Unverified' }}
                                </span>
                                <span class="badge bg-light text-dark border mt-1">{{ ucfirst($user->owner->kyc_status ?: 'unverified') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header">User Activity Logs</div>
                <div class="table-responsive">
                    <table class="table table-turfsaas mb-0 align-middle">
                        <thead><tr><th>Action</th><th>Description</th><th>IP</th><th>Timestamp</th></tr></thead>
                        <tbody>
                            @forelse ($logs as $log)
                                <tr>
                                    <td><span class="badge bg-secondary">{{ $log->action }}</span></td>
                                    <td class="small">{{ $log->description }}</td>
                                    <td class="small text-muted">{{ $log->ip_address }}</td>
                                    <td class="small text-muted">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No activity recorded for this user.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
