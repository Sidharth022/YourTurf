@extends('layouts.dashboard')

@section('title', 'Edit User: ' . $user->name)

@section('content')
    <div class="mb-4">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li><li class="breadcrumb-item active">Edit {{ $user->name }}</li></ol></nav>
        <h1 class="h3 mb-0">Edit User</h1>
    </div>

    <div class="card p-4" style="max-width: 760px;">
        <form action="{{ route('admin.users.update', $user) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Email Address *</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Role *</label>
                    <select name="role" class="form-select">
                        <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="owner" {{ old('role', $user->role) === 'owner' ? 'selected' : '' }}>Turf Owner</option>
                        <option value="customer" {{ old('role', $user->role) === 'customer' ? 'selected' : '' }}>Customer</option>
                    </select>
                </div>
            </div>

            @if ($user->owner || old('role', $user->role) === 'owner')
                <div class="bg-light border rounded-3 p-3 mb-3">
                    <h6 class="fw-bold small text-success mb-2">Owner Business Details</h6>
                    <div class="row g-2" data-location-group data-states-url="{{ route('locations.states') }}" data-cities-url="{{ route('locations.cities') }}">
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Business Name</label>
                            <input type="text" name="business_name" value="{{ old('business_name', $user->owner?->business_name) }}" class="form-control">
                        </div>
                        @include('partials.location-fields', [
                            'withGroupWrapper' => false,
                            'stateName' => 'state',
                            'cityName' => 'city',
                            'stateValue' => old('state', $user->owner?->state),
                            'cityValue' => old('city', $user->owner?->city),
                            'labelClass' => 'form-label small fw-semibold',
                            'stateColClass' => 'col-md-6',
                            'cityColClass' => 'col-md-6',
                        ])
                    </div>
                </div>
            @endif

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">New Password (leave blank to keep)</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="form-control">
                </div>
            </div>

            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editActive" {{ old('is_active', $user->is_active) ? 'checked' : '' }}>
                <label class="form-check-label small fw-semibold" for="editActive">Account Active</label>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">Update User</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
