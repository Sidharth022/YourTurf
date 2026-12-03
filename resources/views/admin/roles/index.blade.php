@extends('layouts.dashboard')

@section('title', 'Roles & Permissions')

@section('content')
    <form action="{{ route('admin.roles.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Roles &amp; Permissions</li></ol></nav>
                <h1 class="h3 mb-0">Role &amp; Module Permission Matrix</h1>
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-lg me-1"></i>Save Permissions</button>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table table-turfsaas mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th>Admin (Full Access)</th>
                            <th>Owner (Tenant Scoped)</th>
                            <th>Customer (Self Scoped)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($permissionsByModule as $module => $perms)
                            <tr>
                                <td class="fw-bold text-capitalize">{{ str_replace('_', ' ', $module) }}</td>
                                @foreach ($roles as $role)
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach ($perms as $perm)
                                                @php $checked = in_array($perm->id, $assigned[$role] ?? [], true); @endphp
                                                <label class="form-check-label small">
                                                    <input
                                                        type="checkbox"
                                                        class="form-check-input me-1"
                                                        name="permissions[{{ $role }}][]"
                                                        value="{{ $perm->id }}"
                                                        {{ $checked ? 'checked' : '' }}
                                                        {{ $role === 'admin' ? 'disabled' : '' }}
                                                    >
                                                    {{ ucfirst($perm->action) }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
@endsection
