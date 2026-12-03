@extends('layouts.dashboard')

@section('title', 'Dynamic Booking Form Builder')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Dynamic Form Builder</li></ol></nav>
            <h1 class="h3 mb-0">Dynamic Booking Form Builder</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('owner.forms.submissions') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-inbox me-1"></i>View Submissions</a>
            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#newFormModal"><i class="bi bi-plus-circle me-1"></i>New Form</button>
        </div>
    </div>

    <!-- Form Selector Bar -->
    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('owner.forms.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <select name="form_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach ($forms as $f)
                        <option value="{{ $f->id }}" @selected($activeForm->id === $f->id)>
                            {{ $f->name }} {{ $f->turf ? '(' . $f->turf->name . ')' : '(All Turfs)' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-7 text-md-end small text-muted">
                Configuring <strong>{{ $activeForm->name }}</strong> &bull; {{ count($activeForm->fields ?? []) }} saved fields
            </div>
        </form>
    </div>

    <div class="row g-4">
        <!-- Left: Field Toolbar & Builder Save Form -->
        <div class="col-lg-6">
            <form id="customFormBuilderSubmit" method="POST" action="{{ route('owner.forms.update', $activeForm) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="fields_json" id="fieldsJsonInput" value="{{ json_encode($activeForm->fields ?? []) }}">

                <div class="card p-3 mb-3">
                    <div class="row g-2 mb-3 small">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Form Name *</label>
                            <input type="text" name="name" class="form-control form-control-sm" value="{{ $activeForm->name }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Linked Turf</label>
                            <select name="turf_id" class="form-select form-select-sm">
                                <option value="">Apply to All Turfs</option>
                                @foreach ($turfs as $turf)
                                    <option value="{{ $turf->id }}" @selected($activeForm->turf_id === $turf->id)>{{ $turf->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-2 small"><i class="bi bi-plus-square text-success me-1"></i>Add Field Type</h6>
                    <div class="fb-toolbar d-flex flex-wrap gap-1 mb-3">
                        <button type="button" class="btn btn-outline-secondary" data-add-field="text"><i class="bi bi-input-cursor-text me-1"></i>Text</button>
                        <button type="button" class="btn btn-outline-secondary" data-add-field="email"><i class="bi bi-envelope me-1"></i>Email</button>
                        <button type="button" class="btn btn-outline-secondary" data-add-field="phone"><i class="bi bi-telephone me-1"></i>Phone</button>
                        <button type="button" class="btn btn-outline-secondary" data-add-field="players"><i class="bi bi-people me-1"></i>Players</button>
                        <button type="button" class="btn btn-outline-secondary" data-add-field="dropdown"><i class="bi bi-menu-button-wide me-1"></i>Dropdown</button>
                        <button type="button" class="btn btn-outline-secondary" data-add-field="radio"><i class="bi bi-ui-radios me-1"></i>Radio</button>
                        <button type="button" class="btn btn-outline-secondary" data-add-field="checkbox"><i class="bi bi-ui-checks me-1"></i>Checkbox</button>
                        <button type="button" class="btn btn-outline-secondary" data-add-field="date"><i class="bi bi-calendar-date me-1"></i>Date</button>
                        <button type="button" class="btn btn-outline-secondary" data-add-field="textarea"><i class="bi bi-textarea-resize me-1"></i>Textarea</button>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="formIsActive" @checked($activeForm->is_active)>
                            <label class="form-check-label small fw-semibold" for="formIsActive">Active</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-lg me-1"></i>Save Form Fields</button>
                    </div>
                </div>
            </form>

            <!-- Editable Field Cards -->
            <div id="formFields">
                @foreach (($activeForm->fields ?? []) as $field)
                    @php
                        $fType = $field['type'] ?? 'text';
                        $hasOptions = in_array($fType, ['dropdown', 'radio', 'checkbox'], true);
                    @endphp
                    <div class="fb-field-card" data-field-id="{{ $field['id'] ?? 'f' }}" data-field-type="{{ $fType }}">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-grip-vertical text-muted"></i>
                                <span class="badge bg-light text-dark border"><i data-fb-icon class="bi bi-ui-checks me-1"></i><span data-fb-type-label>{{ ucfirst($fType) }}</span></span>
                            </div>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-secondary move-up"><i class="bi bi-arrow-up"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary move-down"><i class="bi bi-arrow-down"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger remove-field"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                        <div class="row mt-2 g-2">
                            <div class="col-md-5"><label class="form-label small text-muted mb-1">Field Label</label><input type="text" class="form-control form-control-sm field-label" value="{{ $field['label'] ?? '' }}"></div>
                            <div class="col-md-5 {{ in_array($fType, ['radio', 'checkbox', 'date'], true) ? 'd-none' : '' }}" data-fb-placeholder-wrap><label class="form-label small text-muted mb-1">Placeholder</label><input type="text" class="form-control form-control-sm field-placeholder" value="{{ $field['placeholder'] ?? '' }}"></div>
                            <div class="col-md-2 d-flex align-items-end"><div class="form-check"><input class="form-check-input field-required" type="checkbox" id="req_{{ $field['id'] ?? $loop->index }}" @checked(! empty($field['required']))><label class="form-check-label small" data-fb-req-label for="req_{{ $field['id'] ?? $loop->index }}">Required</label></div></div>
                        </div>
                        <div class="mt-2 {{ $hasOptions ? '' : 'd-none' }}" data-fb-options-wrap>
                            <label class="form-label small text-muted mb-1">Options (comma-separated)</label>
                            <input type="text" class="form-control form-control-sm field-options" value="{{ implode(', ', $field['options'] ?? []) }}">
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Right: Live Preview + Test Submission -->
        <div class="col-lg-6">
            <div class="card sticky-top" style="top:76px;">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-eye text-success me-2"></i>Live Form Preview &amp; Test Enquiry Capture</span>
                    <span class="badge bg-success bg-opacity-10 text-success">Synced</span>
                </div>
                <div class="card-body">
                    <p id="formPreviewEmpty" class="text-muted text-center py-4 d-none">Add fields from the toolbar to build your checkout form.</p>
                    <form method="POST" action="{{ route('owner.forms.submissions.store', $activeForm) }}">
                        @csrf
                        <div class="row g-2 mb-3 p-2 bg-light rounded border small">
                            <div class="col-md-4"><input type="text" name="submitter_name" class="form-control form-control-sm" placeholder="Test Name *" required></div>
                            <div class="col-md-4"><input type="email" name="submitter_email" class="form-control form-control-sm" placeholder="Email"></div>
                            <div class="col-md-4"><input type="text" name="submitter_phone" class="form-control form-control-sm" placeholder="Phone"></div>
                        </div>
                        <div id="formPreviewFields"></div>
                        <button type="submit" class="btn btn-primary w-100 btn-sm mt-2">
                            <i class="bi bi-send me-1"></i>Log Test Submission to Inbox
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- New Form Modal -->
    <div class="modal fade" id="newFormModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Create New Custom Form</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('owner.forms.store') }}">
                    @csrf
                    <input type="hidden" name="fields_json" value="{{ json_encode(\App\Http\Controllers\Owner\FormBuilderController::defaultFields()) }}">
                    <div class="modal-body small">
                        <div class="mb-2"><label class="form-label fw-semibold">Form Name *</label><input type="text" name="name" class="form-control" placeholder="e.g. Tournament Enquiry Form" required></div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Turf</label>
                            <select name="turf_id" class="form-select">
                                <option value="">All Turfs</option>
                                @foreach ($turfs as $turf)
                                    <option value="{{ $turf->id }}">{{ $turf->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Create Form</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reusable HTML Templates for JS -->
    <template id="fbFieldCardTemplate">
        <div class="fb-field-card" data-field-id="" data-field-type="">
            <div class="d-flex justify-content-between align-items-start">
                <div class="d-flex align-items-center gap-2"><i class="bi bi-grip-vertical text-muted"></i><span class="badge bg-light text-dark border"><i data-fb-icon class="bi me-1"></i><span data-fb-type-label></span></span></div>
                <div class="d-flex gap-1"><button type="button" class="btn btn-sm btn-outline-secondary move-up"><i class="bi bi-arrow-up"></i></button><button type="button" class="btn btn-sm btn-outline-secondary move-down"><i class="bi bi-arrow-down"></i></button><button type="button" class="btn btn-sm btn-outline-danger remove-field"><i class="bi bi-trash"></i></button></div>
            </div>
            <div class="row mt-2 g-2">
                <div class="col-md-5"><label class="form-label small text-muted mb-1">Field Label</label><input type="text" class="form-control form-control-sm field-label"></div>
                <div class="col-md-5" data-fb-placeholder-wrap><label class="form-label small text-muted mb-1">Placeholder</label><input type="text" class="form-control form-control-sm field-placeholder"></div>
                <div class="col-md-2 d-flex align-items-end"><div class="form-check"><input class="form-check-input field-required" type="checkbox"><label class="form-check-label small" data-fb-req-label>Required</label></div></div>
            </div>
            <div class="mt-2 d-none" data-fb-options-wrap><label class="form-label small text-muted mb-1">Options (comma-separated)</label><input type="text" class="form-control form-control-sm field-options"></div>
        </div>
    </template>
    <template id="fbPreviewInputTemplate"><div class="mb-3"><label class="form-label small fw-semibold"><span data-preview-label></span> <span class="text-danger d-none" data-preview-required>*</span></label><input type="text" class="form-control form-control-sm"></div></template>
    <template id="fbPreviewTextareaTemplate"><div class="mb-3"><label class="form-label small fw-semibold"><span data-preview-label></span> <span class="text-danger d-none" data-preview-required>*</span></label><textarea class="form-control form-control-sm" rows="2"></textarea></div></template>
    <template id="fbPreviewSelectTemplate"><div class="mb-3"><label class="form-label small fw-semibold"><span data-preview-label></span> <span class="text-danger d-none" data-preview-required>*</span></label><select class="form-select form-select-sm"><option value="" selected disabled>Select option...</option></select></div></template>
    <template id="fbPreviewChoiceGroupTemplate"><div class="mb-3"><label class="form-label small fw-semibold d-block"><span data-preview-label></span> <span class="text-danger d-none" data-preview-required>*</span></label><div data-preview-choices></div></div></template>
    <template id="fbPreviewChoiceItemTemplate"><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox"><label class="form-check-label small"></label></div></template>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/owner-form-builder.js') }}"></script>
@endpush
