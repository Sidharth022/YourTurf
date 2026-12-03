@extends('layouts.dashboard')

@section('title', 'Support Tickets')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('customer.dashboard') }}">Player Panel</a></li><li class="breadcrumb-item active">Support</li></ol></nav>
            <h1 class="h3 mb-0">Support Tickets</h1>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createTicketModal">
            <i class="bi bi-plus-lg me-1"></i>New Ticket
        </button>
    </div>

    <!-- Summary Strip -->
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card kpi-card"><div class="kpi-label">Total Tickets</div><div class="kpi-value">{{ $summary['total'] }}</div></div></div>
        <div class="col-md-4"><div class="card kpi-card"><div class="kpi-label">Active / Open</div><div class="kpi-value">{{ $summary['open'] }}</div></div></div>
        <div class="col-md-4"><div class="card kpi-card"><div class="kpi-label">Resolved / Closed</div><div class="kpi-value">{{ $summary['resolved'] }}</div></div></div>
    </div>

    <!-- Filter -->
    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('customer.support.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all">All Ticket Statuses</option>
                    @foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $k => $lbl)
                        <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <!-- Tickets Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Subject</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Replies</th>
                        <th>Updated</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr>
                            <td class="fw-bold"><code>{{ $ticket->ticket_number }}</code></td>
                            <td>
                                <div class="fw-semibold">{{ $ticket->subject }}</div>
                                @if ($ticket->turf)
                                    <small class="text-muted">{{ $ticket->turf->name }}</small>
                                @endif
                            </td>
                            <td class="small">{{ $ticket->category }}</td>
                            <td><span class="badge badge-{{ $ticket->priority === 'high' ? 'cancelled' : ($ticket->priority === 'normal' ? 'confirmed' : 'draft') }}">{{ ucfirst($ticket->priority) }}</span></td>
                            <td><span class="badge badge-{{ $ticket->status === 'open' ? 'pending' : ($ticket->status === 'in_progress' ? 'confirmed' : ($ticket->status === 'resolved' ? 'completed' : 'draft')) }}">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span></td>
                            <td>{{ $ticket->messages_count }}</td>
                            <td class="small text-muted">{{ $ticket->last_reply_at?->format('d M Y, H:i') ?? $ticket->updated_at?->format('d M Y, H:i') }}</td>
                            <td><a href="{{ route('customer.support.show', $ticket) }}" class="btn btn-sm btn-outline-primary">Open Thread</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No support tickets yet. Click <strong>New Ticket</strong> if you need assistance.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($tickets->hasPages())
            <div class="card-footer">{{ $tickets->links() }}</div>
        @endif
    </div>

    <!-- Create Ticket Modal -->
    <div class="modal fade" id="createTicketModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h6 class="modal-title fw-semibold mb-0">Create Support Ticket</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('customer.support.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body small">
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Subject *</label>
                            <input type="text" name="subject" class="form-control form-control-sm" placeholder="Brief summary of your query" required>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Category *</label>
                                <select name="category" class="form-select form-select-sm" required>
                                    @foreach (['Venue Feedback', 'Booking Issue', 'Payment Issue', 'Refund Request', 'Technical Issue', 'Other'] as $cat)
                                        <option value="{{ $cat }}">{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Priority *</label>
                                <select name="priority" class="form-select form-select-sm" required>
                                    <option value="normal" selected>Normal</option>
                                    <option value="low">Low</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Related Venue (Optional)</label>
                            <select name="turf_id" class="form-select form-select-sm">
                                <option value="">Platform / General Support</option>
                                @foreach ($turfs as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->city }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Message *</label>
                            <textarea name="message" class="form-control form-control-sm" rows="4" placeholder="Describe how our team can help (min 10 chars)..." required></textarea>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Attachment (JPG/PNG/PDF, max 2MB)</label>
                            <input type="file" name="attachment" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Submit Ticket</button></div>
                </form>
            </div>
        </div>
    </div>
@endsection
