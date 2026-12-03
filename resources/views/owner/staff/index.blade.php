@extends('layouts.dashboard')

@section('title', 'Staff & Attendance')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Staff</li></ol></nav>
            <h1 class="h3 mb-0">
                Staff Management
                <span class="badge bg-success bg-opacity-10 text-success fs-6 ms-1">
                    {{ $staffCount }} / {{ $plan ? $plan->formatLimit($plan->max_staff) : '0' }} Used
                </span>
            </h1>
        </div>
        @if ($staffQuotaReached)
            <a href="{{ route('owner.subscription.index') }}" class="btn btn-warning btn-sm"><i class="bi bi-arrow-up-circle me-1"></i>Quota Full — Upgrade Plan</a>
        @else
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                <i class="bi bi-person-plus me-1"></i>Add Staff Member
            </button>
        @endif
    </div>

    <!-- Staff Table -->
    <div class="card mb-4">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Staff Name</th>
                        <th>Contact</th>
                        <th>Assigned Turf</th>
                        <th>Shift (24h)</th>
                        <th>Working Days</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staff as $member)
                        <tr>
                            <td>
                                <strong>{{ $member->name }}</strong>
                                <div class="small text-muted">{{ $member->role_title }}</div>
                            </td>
                            <td>
                                <div>{{ $member->email ?: '—' }}</div>
                                <small class="text-muted">{{ $member->phone }}</small>
                            </td>
                            <td>{{ $member->turf?->name ?? 'All Turfs' }}</td>
                            <td>{{ $member->shift_label }} ({{ $member->shift_start }}–{{ $member->shift_end }})</td>
                            <td class="small">{{ implode(', ', $member->working_days ?? []) ?: '—' }}</td>
                            <td><span class="badge badge-{{ $member->is_active ? 'active' : 'draft' }}">{{ $member->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editStaffModal{{ $member->id }}">Edit</button>
                                <form method="POST" action="{{ route('owner.staff.toggle', $member) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $member->is_active ? 'Disable' : 'Enable' }}</button>
                                </form>
                                <form method="POST" action="{{ route('owner.staff.destroy', $member) }}" class="d-inline" onsubmit="return confirm('Remove staff {{ $member->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No staff members added yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($staff->hasPages())
            <div class="card-footer">{{ $staff->links() }}</div>
        @endif
    </div>

    <!-- Daily Attendance Marker -->
    @if ($staff->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-check text-success me-2"></i>Mark Daily Attendance</span>
                <span class="small text-muted">24-hour clock format</span>
            </div>
            <form method="POST" action="{{ route('owner.staff.attendance') }}">
                @csrf
                <div class="card-body">
                    <div class="row g-2 mb-3 align-items-center small">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-1">Attendance Date</label>
                            <input type="date" name="attendance_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle small mb-0">
                            <thead class="table-light"><tr><th>Staff</th><th>Status</th><th>Check-in Time (24h)</th></tr></thead>
                            <tbody>
                                @foreach ($staff as $member)
                                    <tr>
                                        <td class="fw-semibold">{{ $member->name }} <span class="text-muted">({{ $member->role_title }})</span></td>
                                        <td>
                                            <select name="records[{{ $member->id }}][status]" class="form-select form-select-sm">
                                                <option value="present">Present</option>
                                                <option value="absent">Absent</option>
                                                <option value="leave">Leave</option>
                                                <option value="off_day">Off Day</option>
                                            </select>
                                        </td>
                                        <td><input type="text" name="records[{{ $member->id }}][check_in_time]" class="form-control form-control-sm" value="{{ $member->shift_start }}"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-success btn-sm">Save Attendance Log</button>
                </div>
            </form>
        </div>
    @endif

    <!-- Attendance History -->
    <div class="card">
        <div class="card-header">Recent Attendance Logs</div>
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead><tr><th>Date</th><th>Staff Member</th><th>Status</th><th>Check-in</th></tr></thead>
                <tbody>
                    @forelse ($recentAttendances as $date => $rows)
                        @foreach ($rows as $row)
                            <tr>
                                <td class="fw-semibold">{{ $date }}</td>
                                <td>{{ $row->staffMember?->name ?? '—' }}</td>
                                <td><span class="badge badge-{{ $row->status === 'present' ? 'active' : ($row->status === 'leave' ? 'pending' : ($row->status === 'absent' ? 'cancelled' : 'draft')) }}">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span></td>
                                <td>{{ $row->check_in_time ?: '—' }}</td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No attendance records saved yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Staff Modal -->
    <div class="modal fade" id="addStaffModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Staff Member</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('owner.staff.store') }}">
                    @csrf
                    <div class="modal-body small">
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label fw-semibold">Full Name *</label><input type="text" name="name" class="form-control" required></div>
                            <div class="col-6"><label class="form-label fw-semibold">Role Title *</label><input type="text" name="role_title" class="form-control" value="Ground Supervisor" required></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label fw-semibold">Email</label><input type="email" name="email" class="form-control"></div>
                            <div class="col-6"><label class="form-label fw-semibold">Phone *</label><input type="text" name="phone" class="form-control" required></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Assigned Turf</label>
                                <select name="turf_id" class="form-select">
                                    <option value="">All Turfs</option>
                                    @foreach ($turfs as $turf)
                                        <option value="{{ $turf->id }}">{{ $turf->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Shift *</label>
                                <select name="shift_label" class="form-select">
                                    <option value="Morning">Morning (06:00–14:00)</option>
                                    <option value="Evening">Evening (14:00–22:00)</option>
                                    <option value="Night">Night (18:00–24:00)</option>
                                    <option value="Full Day">Full Day (09:00–19:00)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label fw-semibold">Shift Start (24h)</label><input type="text" name="shift_start" class="form-control" value="06:00"></div>
                            <div class="col-6"><label class="form-label fw-semibold">Shift End (24h)</label><input type="text" name="shift_end" class="form-control" value="14:00"></div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold d-block">Working Days</label>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)
                                    <label class="form-check-label">
                                        <input type="checkbox" name="working_days[]" value="{{ $day }}" class="form-check-input me-1" @checked($day !== 'Sun')>{{ $day }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addStaffActive" checked>
                            <label class="form-check-label fw-semibold" for="addStaffActive">Active</label>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Save Staff</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Staff Modals -->
    @foreach ($staff as $member)
        <div class="modal fade" id="editStaffModal{{ $member->id }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Edit Staff — {{ $member->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form method="POST" action="{{ route('owner.staff.update', $member) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-body small">
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label fw-semibold">Name *</label><input type="text" name="name" class="form-control" value="{{ $member->name }}" required></div>
                                <div class="col-6"><label class="form-label fw-semibold">Role *</label><input type="text" name="role_title" class="form-control" value="{{ $member->role_title }}" required></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label fw-semibold">Email</label><input type="email" name="email" class="form-control" value="{{ $member->email }}"></div>
                                <div class="col-6"><label class="form-label fw-semibold">Phone *</label><input type="text" name="phone" class="form-control" value="{{ $member->phone }}" required></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label fw-semibold">Turf</label>
                                    <select name="turf_id" class="form-select">
                                        <option value="">All Turfs</option>
                                        @foreach ($turfs as $turf)
                                            <option value="{{ $turf->id }}" @selected($member->turf_id === $turf->id)>{{ $turf->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6"><label class="form-label fw-semibold">Shift Label *</label><input type="text" name="shift_label" class="form-control" value="{{ $member->shift_label }}" required></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label fw-semibold">Start</label><input type="text" name="shift_start" class="form-control" value="{{ $member->shift_start }}"></div>
                                <div class="col-6"><label class="form-label fw-semibold">End</label><input type="text" name="shift_end" class="form-control" value="{{ $member->shift_end }}"></div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold d-block">Working Days</label>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)
                                        <label class="form-check-label">
                                            <input type="checkbox" name="working_days[]" value="{{ $day }}" class="form-check-input me-1" @checked(in_array($day, $member->working_days ?? [], true))>{{ $day }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editStaffAct{{ $member->id }}" @checked($member->is_active)>
                                <label class="form-check-label fw-semibold" for="editStaffAct{{ $member->id }}">Active</label>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Update Staff</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endsection
