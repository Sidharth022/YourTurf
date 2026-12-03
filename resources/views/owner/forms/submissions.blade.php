@extends('layouts.dashboard')

@section('title', 'Form Submissions')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Form Submissions</li></ol></nav>
            <h1 class="h3 mb-0">Booking Form Submissions &amp; Enquiries</h1>
        </div>
        <a href="{{ route('owner.forms.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-ui-checks-grid me-1"></i>Edit Form Fields</a>
    </div>

    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('owner.forms.submissions') }}" class="row g-2 align-items-center">
            <div class="col-md-5"><input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search customer name, email, or phone..."></div>
            <div class="col-md-3">
                <select name="form_id" class="form-select form-select-sm">
                    <option value="all">All Forms</option>
                    @foreach ($forms as $f)
                        <option value="{{ $f->id }}" @selected((string) request('form_id') === (string) $f->id)>{{ $f->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="all">All Statuses</option>
                    @foreach (['new', 'reviewed', 'archived'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('owner.forms.submissions') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Submitter</th>
                        <th>Form &amp; Turf</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($submissions as $sub)
                        <tr>
                            <td class="fw-bold">#SUB-{{ $sub->id }}</td>
                            <td>
                                <div class="fw-semibold">{{ $sub->submitter_name }}</div>
                                <small class="text-muted">{{ $sub->submitter_phone ?: $sub->submitter_email }}</small>
                            </td>
                            <td>
                                <div>{{ $sub->customForm?->name ?? 'Custom Form' }}</div>
                                <small class="text-muted">{{ $sub->turf?->name ?? 'All Turfs' }}</small>
                            </td>
                            <td class="small text-muted">{{ $sub->created_at?->format('d M Y, H:i') }}</td>
                            <td><span class="badge badge-{{ $sub->status === 'new' ? 'new' : ($sub->status === 'reviewed' ? 'completed' : 'draft') }}">{{ ucfirst($sub->status) }}</span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#subModal{{ $sub->id }}">View Details</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No form submissions recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($submissions->hasPages())
            <div class="card-footer">{{ $submissions->links() }}</div>
        @endif
    </div>

    @foreach ($submissions as $sub)
        <div class="modal fade" id="subModal{{ $sub->id }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Submission #SUB-{{ $sub->id }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form method="POST" action="{{ route('owner.forms.submissions.status', $sub) }}">
                        @csrf
                        @method('PATCH')
                        <div class="modal-body small">
                            <div class="mb-2"><strong>Customer:</strong> {{ $sub->submitter_name }} ({{ $sub->submitter_phone }} / {{ $sub->submitter_email }})</div>
                            <div class="p-2 bg-light rounded border mb-3">
                                @forelse (($sub->payload ?? []) as $k => $v)
                                    <div class="mb-1"><strong class="text-muted">{{ $k }}:</strong> {{ is_array($v) ? implode(', ', $v) : $v }}</div>
                                @empty
                                    <span class="text-muted">No extra fields submitted.</span>
                                @endforelse
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Update Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    @foreach (['new', 'reviewed', 'archived'] as $st)
                                        <option value="{{ $st }}" @selected($sub->status === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label fw-semibold">Staff Notes</label>
                                <textarea name="notes" class="form-control form-control-sm" rows="2">{{ $sub->notes }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary btn-sm">Update Submission</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endsection
