@extends('layouts.dashboard')

@section('title', 'Paid Add-ons')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Paid Add-ons</li></ol></nav>
            <h1 class="h3 mb-0">Booking Add-ons &amp; Equipment Catalog</h1>
            <p class="small text-muted mb-0">Configure optional paid extras customers can attach during booking checkout.</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createAddonModal">
            <i class="bi bi-plus-lg me-1"></i>Add Paid Add-on
        </button>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Add-on</th>
                        <th>Category</th>
                        <th>Venue Scope</th>
                        <th>Price</th>
                        <th>Pricing Model</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($addons as $addon)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $addon->name }}</div>
                                @if ($addon->description)
                                    <div class="text-muted" style="font-size:0.78rem;">{{ $addon->description }}</div>
                                @endif
                            </td>
                            <td class="text-capitalize">{{ $addon->category }}</td>
                            <td>{{ $addon->turf?->name ?? 'All My Turfs' }}</td>
                            <td class="fw-bold text-success">₹{{ number_format((float) $addon->price, 0) }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $addon->pricing_type)) }} (max {{ $addon->max_quantity }})</td>
                            <td>
                                <form method="POST" action="{{ route('owner.addons.toggle', $addon) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $addon->is_available ? 'btn-outline-success' : 'btn-outline-secondary' }}">
                                        {{ $addon->is_available ? 'Available' : 'Paused' }}
                                    </button>
                                </form>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editAddonModal{{ $addon->id }}">Edit</button>
                                <form method="POST" action="{{ route('owner.addons.destroy', $addon) }}" class="d-inline" onsubmit="return confirm('Delete add-on {{ $addon->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="editAddonModal{{ $addon->id }}" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header"><h5 class="modal-title">Edit Add-on: {{ $addon->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <form method="POST" action="{{ route('owner.addons.update', $addon) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-body small row g-2">
                                            <div class="col-12"><label class="form-label fw-semibold">Name *</label><input type="text" name="name" class="form-control" value="{{ $addon->name }}" required></div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Category *</label>
                                                <select name="category" class="form-select">
                                                    @foreach (['equipment', 'lighting', 'staffing', 'hospitality', 'other'] as $c)
                                                        <option value="{{ $c }}" @selected($addon->category === $c)>{{ ucfirst($c) }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Turf Scope</label>
                                                <select name="turf_id" class="form-select">
                                                    <option value="">All My Turfs</option>
                                                    @foreach ($turfs as $t)
                                                        <option value="{{ $t->id }}" @selected((int) $addon->turf_id === (int) $t->id)>{{ $t->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4"><label class="form-label fw-semibold">Price (₹) *</label><input type="number" step="1" name="price" class="form-control" value="{{ (int) $addon->price }}" required></div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold">Billing Mode *</label>
                                                <select name="pricing_type" class="form-select">
                                                    @foreach (['per_booking' => 'Per Booking', 'per_slot' => 'Per Slot', 'per_player' => 'Per Player'] as $pt => $ptLbl)
                                                        <option value="{{ $pt }}" @selected($addon->pricing_type === $pt)>{{ $ptLbl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4"><label class="form-label fw-semibold">Max Qty *</label><input type="number" name="max_quantity" class="form-control" min="1" max="50" value="{{ $addon->max_quantity }}" required></div>
                                            <div class="col-12">
                                                <div class="form-check form-switch mt-1">
                                                    <input type="hidden" name="is_available" value="0">
                                                    <input class="form-check-input" type="checkbox" name="is_available" value="1" id="addAv{{ $addon->id }}" @checked($addon->is_available)>
                                                    <label class="form-check-label" for="addAv{{ $addon->id }}">Available to Customers</label>
                                                </div>
                                            </div>
                                            <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="2" class="form-control">{{ $addon->description }}</textarea></div>
                                        </div>
                                        <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Update Add-on</button></div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No add-ons created yet. Add Cricket Kits, Footballs or Floodlights to boost order value!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="createAddonModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Create Paid Add-on</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('owner.addons.store') }}">
                    @csrf
                    <div class="modal-body small row g-2">
                        <div class="col-12"><label class="form-label fw-semibold">Add-on Name *</label><input type="text" name="name" class="form-control" placeholder="e.g. Premium Cricket Kit (2 Bats + Stumps + Balls)" required></div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Category *</label>
                            <select name="category" class="form-select">
                                <option value="equipment">Equipment</option>
                                <option value="lighting">Floodlights</option>
                                <option value="staffing">Umpire / Referee</option>
                                <option value="hospitality">Water / Refreshments</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Apply To</label>
                            <select name="turf_id" class="form-select">
                                <option value="">All My Turfs</option>
                                @foreach ($turfs as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Price (₹) *</label><input type="number" name="price" class="form-control" min="0" value="300" required></div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Billing Mode *</label>
                            <select name="pricing_type" class="form-select">
                                <option value="per_booking">Per Booking</option>
                                <option value="per_slot">Per Slot</option>
                                <option value="per_player">Per Player</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Max Qty *</label><input type="number" name="max_quantity" class="form-control" min="1" max="50" value="4" required></div>
                        <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="2" class="form-control" placeholder="Optional details shown on checkout"></textarea></div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Add-on</button></div>
                </form>
            </div>
        </div>
    </div>
@endsection
