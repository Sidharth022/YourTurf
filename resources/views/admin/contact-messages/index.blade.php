@extends('layouts.dashboard')

@section('title', 'Website Enquiries')

@php
    $statusBadge = ['new' => 'badge-new', 'read' => 'bg-secondary', 'replied' => 'badge-active', 'archived' => 'badge-draft'];
@endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Website Enquiries</li></ol></nav>
            <h1 class="h3 mb-1">Website enquiries</h1>
            <p class="text-muted small mb-0">Messages sent from the contact form on the main website. Venue-specific enquiries go to the turf owner instead.</p>
        </div>
        @if ($newCount)
            <span class="badge badge-new">{{ $newCount }} new</span>
        @endif
    </div>

    <div class="card p-3 mb-4">
        <form method="GET" action="{{ route('admin.contact-messages.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search name, email, phone or message…">
            </div>
            <div class="col-md-3">
                <select name="topic" class="form-select form-select-sm">
                    <option value="">All topics</option>
                    @foreach (\App\Models\ContactMessage::TOPICS as $key => $label)
                        <option value="{{ $key }}" @selected(request('topic') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\ContactMessage::STATUSES as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('admin.contact-messages.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-turfsaas table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Received</th>
                        <th>From</th>
                        <th>Topic</th>
                        <th style="min-width: 260px;">Message</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($messages as $msg)
                        <tr>
                            <td class="small text-muted text-nowrap">{{ $msg->created_at?->format('d M Y') }}<br>{{ $msg->created_at?->format('H:i') }}</td>
                            <td>
                                <div class="fw-semibold {{ $msg->status === 'new' ? '' : 'fw-normal' }}">{{ $msg->name }}</div>
                                <div class="small text-muted">{{ $msg->email }}</div>
                            </td>
                            <td class="small text-nowrap">{{ $msg->topicLabel() }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($msg->message, 110) }}</td>
                            <td><span class="badge {{ $statusBadge[$msg->status] ?? 'bg-secondary' }}">{{ ucfirst($msg->status) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('admin.contact-messages.show', $msg) }}" class="btn btn-sm btn-outline-secondary">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-chat-left-text fs-3 d-block mb-2"></i>
                                No website enquiries yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($messages->hasPages())
            <div class="card-footer bg-white">{{ $messages->links() }}</div>
        @endif
    </div>
@endsection
