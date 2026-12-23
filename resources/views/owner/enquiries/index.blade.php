@extends('layouts.dashboard')

@section('title', 'Venue Enquiries')

@php
    $statusBadge = ['new' => 'badge-new', 'read' => 'bg-secondary', 'replied' => 'badge-active', 'archived' => 'badge-draft'];
@endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Venue Enquiries</li></ol></nav>
            <h1 class="h3 mb-1">Venue enquiries</h1>
            <p class="text-muted small mb-0">Messages visitors send from the contact form on your turf pages. You get a notification for each new one.</p>
        </div>
        @if ($newCount)
            <span class="badge badge-new">{{ $newCount }} new</span>
        @endif
    </div>

    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('owner.enquiries.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search name, email, phone or message…">
            </div>
            <div class="col-md-3">
                <select name="turf_id" class="form-select form-select-sm">
                    <option value="all">All venues</option>
                    @foreach ($turfs as $t)
                        <option value="{{ $t->id }}" @selected((string) request('turf_id') === (string) $t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All statuses</option>
                    @foreach (\App\Http\Controllers\Owner\EnquiryController::STATUSES as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('owner.enquiries.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Received</th>
                        <th>Visitor</th>
                        <th>Venue</th>
                        <th style="min-width: 280px;">Message</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enquiries as $enq)
                        @php
                            $waDigits = $enq->phone ? preg_replace('/\D/', '', $enq->phone) : null;
                            if ($waDigits && strlen($waDigits) === 10) { $waDigits = '91' . $waDigits; }
                        @endphp
                        <tr id="enquiry-{{ $enq->id }}" class="{{ (int) $highlightId === $enq->id ? 'is-highlighted' : '' }}">
                            <td class="small text-muted text-nowrap">
                                {{ $enq->created_at?->format('d M Y') }}<br>{{ $enq->created_at?->format('H:i') }}
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $enq->name }}</div>
                                <a href="mailto:{{ $enq->email }}" class="small text-muted text-decoration-none d-block">{{ $enq->email }}</a>
                                @if ($enq->phone)
                                    <a href="tel:{{ $enq->phone }}" class="small text-muted text-decoration-none">{{ $enq->phone }}</a>
                                @endif
                            </td>
                            <td class="small">
                                @if ($enq->turf)
                                    <a href="{{ route('owner.turfs.show', $enq->turf_id) }}" class="text-decoration-none">{{ $enq->turf->name }}</a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="small" style="white-space: pre-line;">{{ $enq->message }}</td>
                            <td><span class="badge {{ $statusBadge[$enq->status] ?? 'bg-secondary' }}">{{ ucfirst($enq->status) }}</span></td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <a href="mailto:{{ $enq->email }}?subject={{ rawurlencode('Re: your enquiry for ' . ($enq->turf?->name ?? 'our venue')) }}" class="btn btn-sm btn-outline-secondary" title="Reply by email">
                                        <i class="bi bi-envelope"></i>
                                    </a>
                                    @if ($waDigits)
                                        <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="Reply on WhatsApp">
                                            <i class="bi bi-whatsapp"></i>
                                        </a>
                                    @endif
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Mark as</button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @foreach (\App\Http\Controllers\Owner\EnquiryController::STATUSES as $st)
                                                @continue($st === $enq->status)
                                                <li>
                                                    <form method="POST" action="{{ route('owner.enquiries.status', $enq) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="{{ $st }}">
                                                        <button type="submit" class="dropdown-item">{{ ucfirst($st) }}</button>
                                                    </form>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-envelope-paper fs-3 d-block mb-2"></i>
                                No enquiries yet. They will appear here when visitors use the contact form on your turf page.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($enquiries->hasPages())
            <div class="card-footer bg-white">{{ $enquiries->links() }}</div>
        @endif
    </div>
@endsection

@if ($highlightId)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var row = document.getElementById('enquiry-{{ (int) $highlightId }}');
                if (row) row.scrollIntoView({ block: 'center' });
            });
        </script>
    @endpush
@endif
