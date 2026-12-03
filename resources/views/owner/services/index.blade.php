@extends('layouts.dashboard')

@section('title', 'Turf Services')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Services</li></ol></nav>
            <h1 class="h3 mb-0">
                Turf Services
                <span class="badge bg-success bg-opacity-10 text-success fs-6 ms-1">
                    {{ $serviceCount }} / {{ $plan ? $plan->formatLimit($plan->max_services) : '0' }} Used
                </span>
            </h1>
        </div>
        @if ($turfs->isEmpty())
            <a href="{{ route('owner.turfs.wizard.create') }}" class="btn btn-warning btn-sm"><i class="bi bi-magic me-1"></i>Create a Turf First</a>
        @elseif ($serviceQuotaReached)
            <a href="{{ route('owner.subscription.index') }}" class="btn btn-warning btn-sm"><i class="bi bi-arrow-up-circle me-1"></i>Upgrade for More Services</a>
        @else
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addServiceModal">
                <i class="bi bi-plus-circle me-1"></i>Add Service
            </button>
        @endif
    </div>

    <!-- Filters -->
    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('owner.services.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4"><input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search service title or slug..."></div>
            <div class="col-md-3">
                <select name="turf_id" class="form-select form-select-sm">
                    <option value="all">All Turfs</option>
                    @foreach ($turfs as $turf)
                        <option value="{{ $turf->id }}" @selected((string) request('turf_id') === (string) $turf->id)>{{ $turf->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="all">All Statuses</option>
                    <option value="published" @selected(request('status') === 'published')>Published</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('owner.services.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Service Title &amp; Slug</th>
                        <th>Turf</th>
                        <th>Duration (30m×)</th>
                        <th>Price (₹)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($services as $service)
                        <tr>
                            <td>
                                <strong>{{ $service->title }}</strong>
                                @if ($service->is_featured)
                                    <span class="badge bg-warning text-dark ms-1">Featured</span>
                                @endif
                                <div class="small text-muted"><code>{{ $service->slug }}</code></div>
                            </td>
                            <td>{{ $service->turf?->name ?? '—' }}</td>
                            <td>{{ $service->duration_minutes }} mins ({{ $service->slotCount() }} slot{{ $service->slotCount() > 1 ? 's' : '' }})</td>
                            <td class="fw-semibold">{{ format_currency($service->price) }}</td>
                            <td><span class="badge badge-{{ $service->status === 'published' ? 'active' : 'draft' }}">{{ ucfirst($service->status) }}</span></td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editServiceModal{{ $service->id }}">Edit</button>
                                <form method="POST" action="{{ route('owner.services.toggle', $service) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $service->status === 'published' ? 'Draft' : 'Publish' }}</button>
                                </form>
                                <form method="POST" action="{{ route('owner.services.destroy', $service) }}" class="d-inline" onsubmit="return confirm('Delete service {{ $service->title }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No services created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($services->hasPages())
            <div class="card-footer">{{ $services->links() }}</div>
        @endif
    </div>

    <!-- Add Service Modal -->
    <div class="modal fade" id="addServiceModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Turf Service</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('owner.services.store') }}">
                    @csrf
                    <div class="modal-body small row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Service Title *</label>
                            <input type="text" name="title" id="srvTitleInput" class="form-control" placeholder="e.g. Box Cricket - Full Turf" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">URL Slug</label>
                            <input type="text" name="slug" id="srvSlugInput" class="form-control" placeholder="auto-generated-from-title">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Assign to Turf *</label>
                            <select name="turf_id" class="form-select" required>
                                @foreach ($turfs as $turf)
                                    <option value="{{ $turf->id }}">{{ $turf->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Duration (Multiple of 30m) *</label>
                            <select name="duration_minutes" class="form-select" required>
                                @foreach ([30 => '30 mins (1 slot)', 60 => '60 mins (2 slots)', 90 => '90 mins (3 slots)', 120 => '120 mins (4 slots)', 180 => '180 mins (6 slots)'] as $mins => $lbl)
                                    <option value="{{ $mins }}" @selected($mins === 60)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Package Price (₹) *</label>
                            <input type="number" name="price" class="form-control" step="1" min="0" value="1600" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Service Description</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">SEO Meta Description</label>
                            <textarea name="seo_description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Publish Status</label>
                            <select name="status" class="form-select">
                                <option value="published">Published (Visible)</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="addSrvFeat">
                                <label class="form-check-label fw-semibold" for="addSrvFeat">Featured Service</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Service Modals -->
    @foreach ($services as $service)
        <div class="modal fade" id="editServiceModal{{ $service->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Edit Service — {{ $service->title }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form method="POST" action="{{ route('owner.services.update', $service) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-body small row g-3">
                            <div class="col-md-6"><label class="form-label fw-semibold">Service Title *</label><input type="text" name="title" class="form-control" value="{{ $service->title }}" required></div>
                            <div class="col-md-6"><label class="form-label fw-semibold">Slug</label><input type="text" name="slug" class="form-control" value="{{ $service->slug }}"></div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Turf *</label>
                                <select name="turf_id" class="form-select" required>
                                    @foreach ($turfs as $turf)
                                        <option value="{{ $turf->id }}" @selected($service->turf_id === $turf->id)>{{ $turf->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Duration *</label>
                                <select name="duration_minutes" class="form-select" required>
                                    @foreach ([30, 60, 90, 120, 150, 180] as $mins)
                                        <option value="{{ $mins }}" @selected((int) $service->duration_minutes === $mins)>{{ $mins }} mins ({{ $mins / 30 }} slot{{ $mins > 30 ? 's' : '' }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4"><label class="form-label fw-semibold">Price (₹) *</label><input type="number" name="price" class="form-control" step="0.01" value="{{ $service->price }}" required></div>
                            <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" class="form-control" rows="2">{{ $service->description }}</textarea></div>
                            <div class="col-12"><label class="form-label fw-semibold">SEO Meta Description</label><textarea name="seo_description" class="form-control" rows="2">{{ $service->seo_description }}</textarea></div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Status</label>
                                <select name="status" class="form-select">
                                    <option value="published" @selected($service->status === 'published')>Published</option>
                                    <option value="draft" @selected($service->status === 'draft')>Draft</option>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="editSrvFeat{{ $service->id }}" @checked($service->is_featured)>
                                    <label class="form-check-label fw-semibold" for="editSrvFeat{{ $service->id }}">Featured Service</label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm">Update Service</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endsection

@push('scripts')
<script>
document.getElementById('srvTitleInput')?.addEventListener('input', function () {
    const slugEl = document.getElementById('srvSlugInput');
    if (slugEl) {
        slugEl.value = this.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    }
});
</script>
@endpush
