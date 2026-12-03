@extends('layouts.dashboard')

@section('title', 'Leads CRM Pipeline')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Leads CRM</li></ol></nav>
            <h1 class="h3 mb-0">5-Stage Leads &amp; Tournament Pipeline</h1>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addLeadModal">
            <i class="bi bi-plus-circle me-1"></i>Add Lead
        </button>
    </div>

    <!-- Pipeline KPIs & Filter -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Total Leads</div><div class="kpi-value">{{ $pipelineSummary['total'] }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Open Pipeline Value</div><div class="kpi-value text-primary">{{ format_currency($pipelineSummary['open_value']) }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Converted Leads</div><div class="kpi-value text-success">{{ $pipelineSummary['converted_count'] }}</div></div></div>
        <div class="col-md-3 col-6"><div class="card kpi-card"><div class="kpi-label">Converted Value</div><div class="kpi-value text-success">{{ format_currency($pipelineSummary['converted_value']) }}</div></div></div>
    </div>

    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('owner.leads.index') }}" class="row g-2 align-items-center">
            <div class="col-md-6"><input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search lead name, phone, or sport interest..."></div>
            <div class="col-md-4">
                <select name="turf_id" class="form-select form-select-sm">
                    <option value="all">All Turfs</option>
                    @foreach ($turfs as $turf)
                        <option value="{{ $turf->id }}" @selected((string) request('turf_id') === (string) $turf->id)>{{ $turf->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('owner.leads.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <!-- 5 Kanban Columns -->
    <div class="row g-3">
        @php
            $stageMeta = [
                'new' => ['label' => 'New', 'badge' => 'badge-new'],
                'contacted' => ['label' => 'Contacted', 'badge' => 'badge-contacted'],
                'interested' => ['label' => 'Interested', 'badge' => 'badge-interested'],
                'converted' => ['label' => 'Converted', 'badge' => 'badge-converted'],
                'lost' => ['label' => 'Lost', 'badge' => 'badge-lost'],
            ];
        @endphp

        @foreach ($stageMeta as $stageKey => $meta)
            @php $items = $leadsByStage[$stageKey] ?? collect(); @endphp
            <div class="col-xl col-md-6">
                <div class="lead-column border h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge {{ $meta['badge'] }}">{{ $meta['label'] }}</span>
                        <small class="fw-bold">{{ $items->count() }}</small>
                    </div>

                    @forelse ($items as $lead)
                        <div class="lead-card {{ $stageKey === 'converted' ? 'border-success' : '' }}">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="fw-bold">{{ $lead->name }}</div>
                                @if ($lead->estimated_value > 0)
                                    <span class="badge bg-light text-dark border">₹{{ number_format((float) $lead->estimated_value, 0) }}</span>
                                @endif
                            </div>
                            <div class="text-muted small">{{ $lead->phone }}</div>
                            <div class="mt-1 d-flex flex-wrap gap-1">
                                <span class="badge bg-light text-dark border">{{ $lead->sport_interest }}</span>
                                <span class="small text-muted">{{ $lead->source }}</span>
                            </div>
                            @if ($lead->notes)
                                <div class="small text-muted text-truncate-2 mt-1">{{ $lead->notes }}</div>
                            @endif
                            <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#leadModal{{ $lead->id }}">Details</button>
                                @if ($stageKey !== 'converted')
                                    <form method="POST" action="{{ route('owner.leads.stage', $lead) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="stage" value="converted">
                                        <button type="submit" class="btn btn-success btn-sm py-0 px-2">Mark Converted</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted small py-4">No leads in {{ $meta['label'] }}.</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    <!-- Add Lead Modal -->
    <div class="modal fade" id="addLeadModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add New Enquiry Lead</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('owner.leads.store') }}">
                    @csrf
                    <div class="modal-body small">
                        <div class="mb-2"><label class="form-label fw-semibold">Contact / Organization Name *</label><input type="text" name="name" class="form-control" required></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label fw-semibold">Phone *</label><input type="text" name="phone" class="form-control" required></div>
                            <div class="col-6"><label class="form-label fw-semibold">Email</label><input type="email" name="email" class="form-control"></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Turf</label>
                                <select name="turf_id" class="form-select">
                                    <option value="">General Enquiry</option>
                                    @foreach ($turfs as $turf)
                                        <option value="{{ $turf->id }}">{{ $turf->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6"><label class="form-label fw-semibold">Est. Value (₹)</label><input type="number" name="estimated_value" class="form-control" value="5000" min="0"></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Sport Interest</label>
                                <select name="sport_interest" class="form-select">
                                    <option>Box Cricket</option>
                                    <option>Football 7v7</option>
                                    <option>Corporate Tournament</option>
                                    <option>Coaching</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Lead Source</label>
                                <select name="source" class="form-select">
                                    <option>Website</option>
                                    <option>Phone</option>
                                    <option>Walk-in</option>
                                    <option>Social Media</option>
                                    <option>Referral</option>
                                </select>
                            </div>
                        </div>
                        <div><label class="form-label fw-semibold">Initial Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Add Lead</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Lead Detail & Notes Modals -->
    @foreach ($leads as $lead)
        <div class="modal fade" id="leadModal{{ $lead->id }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Lead: {{ $lead->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body small">
                        <div class="mb-2"><strong>Phone:</strong> {{ $lead->phone }} &bull; <strong>Source:</strong> {{ $lead->source }}</div>

                        <form method="POST" action="{{ route('owner.leads.stage', $lead) }}" class="mb-3">
                            @csrf
                            @method('PATCH')
                            <label class="form-label fw-semibold">Move Pipeline Stage</label>
                            <div class="input-group input-group-sm">
                                <select name="stage" class="form-select">
                                    @foreach (\App\Models\Lead::STAGES as $st)
                                        <option value="{{ $st }}" @selected($lead->stage === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary">Update Stage</button>
                            </div>
                        </form>

                        <h6 class="fw-bold small">Notes Timeline</h6>
                        <div class="p-2 bg-light rounded border mb-3" style="max-height:150px;overflow-y:auto;">
                            @forelse ($lead->leadNotes as $ln)
                                <div class="pb-1 mb-1 border-bottom">
                                    <div>{{ $ln->note }}</div>
                                    <small class="text-muted">{{ $ln->created_at?->diffForHumans() }}</small>
                                </div>
                            @empty
                                <span class="text-muted">No follow-up notes yet.</span>
                            @endforelse
                        </div>

                        <form method="POST" action="{{ route('owner.leads.notes.store', $lead) }}">
                            @csrf
                            <label class="form-label fw-semibold">Add Follow-up Note</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="note" class="form-control" placeholder="Called captain, confirming slot tomorrow..." required>
                                <button type="submit" class="btn btn-outline-success">Add Note</button>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <form method="POST" action="{{ route('owner.leads.destroy', $lead) }}" onsubmit="return confirm('Delete lead {{ $lead->name }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete Lead</button>
                        </form>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
