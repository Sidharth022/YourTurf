@extends('layouts.dashboard')

@section('title', 'Venue Policies')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" integrity="sha384-ecIckRi4QlKYya/FQUbBUjS4qp65jF/J87Guw5uzTbO1C1Jfa/6kYmd6dXUF6D7i" crossorigin="anonymous">
@endpush

@php
    $firstWithError = collect($policies)->keys()->first(fn ($key) => $errors->has($policies[$key]['column']));
    $activeTab = $firstWithError ?? 'terms';
@endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Venue Policies</li></ol></nav>
            <h1 class="h3 mb-1">Venue policies</h1>
            <p class="text-muted small mb-0">One set of policies for your business. They apply to all your venues and are linked from your venue website footer and the booking pages.</p>
        </div>
    </div>

    @unless ($hasLiveVenue)
        <div class="alert alert-light border d-flex gap-2 align-items-start small">
            <i class="bi bi-info-circle text-success mt-1"></i>
            <div>Your policy pages become public when your first venue is live. Until then, only you can preview them.</div>
        </div>
    @endunless

    <div class="row g-4">
        <div class="col-xl-8">
            <form method="POST" action="{{ route('owner.policies.update') }}" id="policiesForm" class="card yt-policy-card">
                @csrf
                @method('PUT')

                <div class="card-header bg-white border-bottom-0 pt-3 px-3 pb-0">
                    <ul class="nav nav-tabs yt-policy-tabs" role="tablist">
                        @foreach ($policies as $key => $policy)
                            @php $written = filled($owner->{$policy['column']}); @endphp
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === $key ? 'active' : '' }}" id="tab-{{ $key }}" data-bs-toggle="tab" data-bs-target="#pane-{{ $key }}" type="button" role="tab" aria-controls="pane-{{ $key }}" aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}">
                                    <i class="bi {{ $policy['icon'] }} me-1"></i>{{ $policy['title'] }}
                                    @if ($errors->has($policy['column']))
                                        <span class="yt-policy-dot is-error" title="Has an error"></span>
                                    @elseif ($written)
                                        <span class="yt-policy-dot is-done" title="Published"></span>
                                    @endif
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="card-body tab-content pt-3">
                    @foreach ($policies as $key => $policy)
                        @php
                            $column = $policy['column'];
                            $written = filled($owner->{$column});
                            $updated = $owner->{$policy['updated']};
                        @endphp
                        <div class="tab-pane fade {{ $activeTab === $key ? 'show active' : '' }}" id="pane-{{ $key }}" role="tabpanel" aria-labelledby="tab-{{ $key }}" tabindex="0">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div class="small">
                                    @if ($written)
                                        <span class="badge badge-active me-1">Published</span>
                                        <span class="text-muted">Last updated {{ $updated?->format('j M Y, g:i A') ?? '—' }}</span>
                                    @else
                                        <span class="badge bg-secondary me-1">Standard policy</span>
                                        <span class="text-muted">Visitors see the standard {{ setting('site_name', 'YourTurf') }} policy until you save your own.</span>
                                    @endif
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-use-template="{{ $key }}">
                                        <i class="bi bi-file-earmark-plus me-1"></i>Use standard template
                                    </button>
                                    <a href="{{ route('venue.policy', ['owner' => $owner->slug, 'policy' => $key]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-box-arrow-up-right me-1"></i>Preview
                                    </a>
                                </div>
                            </div>

                            <label for="field-{{ $key }}" class="visually-hidden">{{ $policy['title'] }}</label>
                            <textarea id="field-{{ $key }}" name="{{ $column }}" rows="14" class="form-control font-monospace small @error($column) is-invalid @enderror" data-policy-source="{{ $key }}">{{ old($column, $owner->{$column}) }}</textarea>
                            <div class="yt-policy-editor d-none" data-policy-editor="{{ $key }}" aria-label="{{ $policy['title'] }} editor"></div>
                            @error($column)
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror

                            <div class="d-flex justify-content-between small text-muted mt-2">
                                <span>Use headings for each section and keep sentences short.</span>
                                <span data-word-count="{{ $key }}"></span>
                            </div>

                            <template id="policy-template-{{ $key }}">{!! $templates[$key] !!}</template>
                        </div>
                    @endforeach
                </div>

                <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="small text-muted" data-dirty-note hidden><i class="bi bi-circle-fill text-warning me-1" style="font-size:.5rem;vertical-align:middle;"></i>You have unsaved changes</span>
                    <span class="small text-muted" data-clean-note>Clear a policy completely to go back to the standard one.</span>
                    <button type="submit" class="btn btn-primary px-4" data-save-btn>
                        <i class="bi bi-check2 me-1"></i>Save policies
                    </button>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            <div class="card p-3 mb-3">
                <h2 class="h6 mb-2">Where these appear</h2>
                <ul class="small text-muted mb-0 ps-3">
                    <li class="mb-1">Footer of every venue website you run</li>
                    <li class="mb-1">Slot selection and payment pages, above the pay button</li>
                    <li>Their own pages, which you can share with players</li>
                </ul>
            </div>
            <div class="card p-3 mb-3">
                <h2 class="h6 mb-2">Public links</h2>
                <div class="d-flex flex-column gap-2 small">
                    @foreach ($policies as $key => $policy)
                        @php $url = route('venue.policy', ['owner' => $owner->slug, 'policy' => $key]); @endphp
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi {{ $policy['icon'] }}"></i></span>
                            <input type="text" class="form-control" value="{{ $url }}" readonly aria-label="{{ $policy['title'] }} link">
                            <button class="btn btn-outline-secondary" type="button" data-copy="{{ $url }}" title="Copy link"><i class="bi bi-clipboard"></i></button>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card p-3">
                <h2 class="h6 mb-2">Tips</h2>
                <ul class="small text-muted mb-0 ps-3">
                    <li class="mb-1">Your cancellation cut-off for online refunds is set per venue in <strong>Payment rules</strong>. Make sure your Refund policy matches it.</li>
                    <li class="mb-1">Mention rain, power cuts and maintenance — what players get if you cancel.</li>
                    <li>These templates are a starting point, not legal advice. Have them checked if you are unsure.</li>
                </ul>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js" integrity="sha384-utBUCeG4SYaCm4m7GQZYr8Hy8Fpy3V4KGjBZaf4WTKOcwhCYpt/0PfeEe3HNlwx8" crossorigin="anonymous"></script>
    <script>
    (function () {
        var form = document.getElementById('policiesForm');
        if (!form || typeof Quill === 'undefined') { return; } // plain textareas still work

        var editors = {};
        var dirty = false;
        var dirtyNote = form.querySelector('[data-dirty-note]');
        var cleanNote = form.querySelector('[data-clean-note]');

        function markDirty() {
            if (dirty) { return; }
            dirty = true;
            dirtyNote.hidden = false;
            cleanNote.hidden = true;
        }

        function updateCount(key) {
            var text = editors[key].getText().trim();
            var words = text ? text.split(/\s+/).length : 0;
            var el = form.querySelector('[data-word-count="' + key + '"]');
            if (el) { el.textContent = words + (words === 1 ? ' word' : ' words'); }
        }

        form.querySelectorAll('[data-policy-editor]').forEach(function (holder) {
            var key = holder.getAttribute('data-policy-editor');
            var source = form.querySelector('[data-policy-source="' + key + '"]');

            holder.classList.remove('d-none');
            source.classList.add('d-none');

            var quill = new Quill(holder, {
                theme: 'snow',
                placeholder: 'Write your policy here, or click "Use standard template" to start from a ready-made version…',
                modules: {
                    toolbar: [
                        [{ header: [2, 3, false] }],
                        ['bold', 'italic', 'underline'],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['link', 'blockquote'],
                        ['clean']
                    ]
                }
            });

            // Stored HTML is sanitized on the server before saving.
            if (source.value.trim() !== '') {
                quill.clipboard.dangerouslyPasteHTML(source.value, 'silent');
            }
            quill.history.clear();

            quill.on('text-change', function (delta, old, origin) {
                if (origin === 'user' || origin === 'api') { markDirty(); }
                updateCount(key);
            });

            editors[key] = quill;
            updateCount(key);
        });

        form.querySelectorAll('[data-use-template]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var key = btn.getAttribute('data-use-template');
                var quill = editors[key];
                var tpl = document.getElementById('policy-template-' + key);
                if (!quill || !tpl) { return; }

                var apply = function () {
                    quill.setContents([]);
                    quill.clipboard.dangerouslyPasteHTML(0, tpl.innerHTML, 'api');
                    quill.setSelection(0, 0);
                };

                if (quill.getText().trim() === '') { apply(); return; }

                if (window.Swal) {
                    Swal.fire({
                        title: 'Replace current text?',
                        text: 'The standard template will replace what is in this editor. You can still undo with Ctrl+Z before saving.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Replace',
                        cancelButtonText: 'Keep my text'
                    }).then(function (r) { if (r.isConfirmed) { apply(); } });
                } else if (window.confirm('Replace the current text with the standard template?')) {
                    apply();
                }
            });
        });

        form.addEventListener('submit', function () {
            Object.keys(editors).forEach(function (key) {
                var quill = editors[key];
                var source = form.querySelector('[data-policy-source="' + key + '"]');
                source.value = quill.getText().trim() === '' ? '' : quill.getSemanticHTML();
            });
            dirty = false;
            var btn = form.querySelector('[data-save-btn]');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Saving…';
        });

        window.addEventListener('beforeunload', function (e) {
            if (!dirty) { return; }
            e.preventDefault();
            e.returnValue = '';
        });

        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var url = btn.getAttribute('data-copy');
                var done = function () {
                    btn.innerHTML = '<i class="bi bi-check2"></i>';
                    setTimeout(function () { btn.innerHTML = '<i class="bi bi-clipboard"></i>'; }, 1500);
                };
                if (navigator.clipboard) { navigator.clipboard.writeText(url).then(done); }
            });
        });
    })();
    </script>
@endpush
