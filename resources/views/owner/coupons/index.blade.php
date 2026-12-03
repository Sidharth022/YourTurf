@extends('layouts.dashboard')

@section('title', 'Promo Coupons')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Promo Coupons</li></ol></nav>
            <h1 class="h3 mb-0">Promo Coupons &amp; Discount Codes</h1>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCouponModal">
            <i class="bi bi-plus-circle me-1"></i>Create Coupon
        </button>
    </div>

    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('owner.coupons.index') }}" class="row g-2 align-items-center">
            <div class="col-md-9"><input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search coupon code or campaign title..."></div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Search</button>
                <a href="{{ route('owner.coupons.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Coupon Code</th>
                        <th>Type</th>
                        <th>Value</th>
                        <th>Min Order</th>
                        <th>Usage</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        @php $computed = $coupon->computedStatus(); @endphp
                        <tr>
                            <td>
                                <code class="fw-bold fs-6">{{ $coupon->code }}</code>
                                @if ($coupon->title)
                                    <div class="small text-muted">{{ $coupon->title }}</div>
                                @endif
                            </td>
                            <td class="text-capitalize">{{ $coupon->discount_type }}</td>
                            <td class="fw-semibold">
                                {{ $coupon->discount_type === 'percent' ? number_format((float) $coupon->discount_value, 0) . '%' : format_currency($coupon->discount_value) }}
                            </td>
                            <td>{{ format_currency($coupon->min_order_amount) }}</td>
                            <td>{{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}</td>
                            <td>{{ $coupon->expires_at?->format('d M Y') ?? 'No expiry' }}</td>
                            <td>
                                <span class="badge badge-{{ $computed === 'active' ? 'active' : ($computed === 'expired' ? 'draft' : 'cancelled') }}">
                                    {{ ucfirst($computed) }}
                                </span>
                            </td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCouponModal{{ $coupon->id }}">Edit</button>
                                <form method="POST" action="{{ route('owner.coupons.toggle', $coupon) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $coupon->is_active ? 'Disable' : 'Enable' }}</button>
                                </form>
                                <form method="POST" action="{{ route('owner.coupons.destroy', $coupon) }}" class="d-inline" onsubmit="return confirm('Delete coupon {{ $coupon->code }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No coupons created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($coupons->hasPages())
            <div class="card-footer">{{ $coupons->links() }}</div>
        @endif
    </div>

    <!-- Add Coupon Modal -->
    <div class="modal fade" id="addCouponModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Create Promo Coupon</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('owner.coupons.store') }}">
                    @csrf
                    <div class="modal-body small">
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label fw-semibold">Coupon Code *</label><input type="text" name="code" class="form-control text-uppercase" placeholder="TURF10" required></div>
                            <div class="col-6"><label class="form-label fw-semibold">Campaign Title</label><input type="text" name="title" class="form-control" placeholder="Morning Special"></div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold d-block">Discount Type</label>
                            <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="discount_type" id="addCpPct" value="percent" checked><label class="form-check-label" for="addCpPct">Percentage (%)</label></div>
                            <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="discount_type" id="addCpFlat" value="flat"><label class="form-check-label" for="addCpFlat">Flat Amount (₹)</label></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label fw-semibold">Discount Value *</label><input type="number" name="discount_value" class="form-control" value="10" min="1" required></div>
                            <div class="col-6"><label class="form-label fw-semibold">Min Order (₹)</label><input type="number" name="min_order_amount" class="form-control" value="1000" min="0"></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label fw-semibold">Usage Limit</label><input type="number" name="usage_limit" class="form-control" value="200" min="1"></div>
                            <div class="col-6"><label class="form-label fw-semibold">Expiry Date</label><input type="date" name="expires_at" class="form-control"></div>
                        </div>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addCpAct" checked>
                            <label class="form-check-label fw-semibold" for="addCpAct">Active</label>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Save Coupon</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Coupon Modals -->
    @foreach ($coupons as $coupon)
        <div class="modal fade" id="editCouponModal{{ $coupon->id }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Edit Coupon {{ $coupon->code }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form method="POST" action="{{ route('owner.coupons.update', $coupon) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-body small">
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label fw-semibold">Coupon Code *</label><input type="text" name="code" class="form-control text-uppercase" value="{{ $coupon->code }}" required></div>
                                <div class="col-6"><label class="form-label fw-semibold">Title</label><input type="text" name="title" class="form-control" value="{{ $coupon->title }}"></div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold d-block">Discount Type</label>
                                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="discount_type" id="editCpPct{{ $coupon->id }}" value="percent" @checked($coupon->discount_type === 'percent')><label class="form-check-label" for="editCpPct{{ $coupon->id }}">Percentage (%)</label></div>
                                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="discount_type" id="editCpFlat{{ $coupon->id }}" value="flat" @checked($coupon->discount_type === 'flat')><label class="form-check-label" for="editCpFlat{{ $coupon->id }}">Flat Amount (₹)</label></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label fw-semibold">Value *</label><input type="number" name="discount_value" class="form-control" value="{{ (int) $coupon->discount_value }}" required></div>
                                <div class="col-6"><label class="form-label fw-semibold">Min Order (₹)</label><input type="number" name="min_order_amount" class="form-control" value="{{ (int) $coupon->min_order_amount }}"></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label fw-semibold">Usage Limit</label><input type="number" name="usage_limit" class="form-control" value="{{ $coupon->usage_limit }}"></div>
                                <div class="col-6"><label class="form-label fw-semibold">Expiry Date</label><input type="date" name="expires_at" class="form-control" value="{{ $coupon->expires_at?->format('Y-m-d') }}"></div>
                            </div>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editCpAct{{ $coupon->id }}" @checked($coupon->is_active)>
                                <label class="form-check-label fw-semibold" for="editCpAct{{ $coupon->id }}">Active</label>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Update Coupon</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endsection
