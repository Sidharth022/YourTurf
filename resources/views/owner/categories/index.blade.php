@extends('layouts.dashboard')

@section('title', 'Sport Categories')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Sport Categories</li></ol></nav>
            <h1 class="h3 mb-0">Turf Sport Categories &amp; Player Caps</h1>
            <p class="small text-muted mb-0">Assign categories to turfs and set default sport-specific player limits (e.g. Cricket max 25 players).</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
            <i class="bi bi-plus-lg me-1"></i>New Category
        </button>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Category</th>
                        <th>Default Max Players</th>
                        <th>Turfs Linked</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $cat)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success bg-opacity-10 text-success p-2"><i class="bi {{ $cat->icon }}"></i></span>
                                    <div>
                                        <div class="fw-semibold">{{ $cat->name }}</div>
                                        @if ($cat->description)
                                            <div class="text-muted" style="font-size:0.78rem;">{{ \Illuminate\Support\Str::limit($cat->description, 80) }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="fw-semibold">{{ $cat->default_max_players }} players</span></td>
                            <td>{{ $cat->turfs_count }} turf(s)</td>
                            <td>
                                <span class="badge {{ $cat->is_active ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-secondary' }}">
                                    {{ $cat->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editCategoryModal{{ $cat->id }}">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('owner.categories.destroy', $cat) }}" class="d-inline" onsubmit="return confirm('Delete category {{ $cat->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="editCategoryModal{{ $cat->id }}" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header"><h5 class="modal-title">Edit Category: {{ $cat->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <form method="POST" action="{{ route('owner.categories.update', $cat) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-body small row g-2">
                                            <div class="col-md-8"><label class="form-label fw-semibold">Name *</label><input type="text" name="name" class="form-control" value="{{ $cat->name }}" required></div>
                                            <div class="col-md-4"><label class="form-label fw-semibold">Max Players *</label><input type="number" name="default_max_players" class="form-control" min="2" max="200" value="{{ $cat->default_max_players }}" required></div>
                                            <div class="col-md-6"><label class="form-label fw-semibold">Bootstrap Icon Class</label><input type="text" name="icon" class="form-control" value="{{ $cat->icon }}"></div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <div class="form-check form-switch mb-2">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="catAct{{ $cat->id }}" @checked($cat->is_active)>
                                                    <label class="form-check-label" for="catAct{{ $cat->id }}">Active</label>
                                                </div>
                                            </div>
                                            <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="2" class="form-control">{{ $cat->description }}</textarea></div>
                                        </div>
                                        <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Update Category</button></div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">No sport categories found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="createCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Sport Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('owner.categories.store') }}">
                    @csrf
                    <div class="modal-body small row g-2">
                        <div class="col-md-8"><label class="form-label fw-semibold">Category Name *</label><input type="text" name="name" class="form-control" placeholder="e.g. Pickleball" required></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Default Max Players *</label><input type="number" name="default_max_players" class="form-control" min="2" max="200" value="25" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Icon Class</label><input type="text" name="icon" class="form-control" value="bi-trophy"></div>
                        <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="2" class="form-control" placeholder="Short description of court rules &amp; setup"></textarea></div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Category</button></div>
                </form>
            </div>
        </div>
    </div>
@endsection
