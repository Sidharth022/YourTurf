@extends('layouts.dashboard')

@section('title', 'Website Enquiry #' . $contactMessage->id)

@php
    $statusBadge = ['new' => 'badge-new', 'read' => 'bg-secondary', 'replied' => 'badge-active', 'archived' => 'badge-draft'];
    $waDigits = $contactMessage->phone ? preg_replace('/\D/', '', $contactMessage->phone) : null;
    if ($waDigits && strlen($waDigits) === 10) { $waDigits = '91' . $waDigits; }
@endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.contact-messages.index') }}">Website Enquiries</a></li>
                    <li class="breadcrumb-item active">#{{ $contactMessage->id }}</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0">{{ $contactMessage->topicLabel() }}</h1>
        </div>
        <span class="badge {{ $statusBadge[$contactMessage->status] ?? 'bg-secondary' }}">{{ ucfirst($contactMessage->status) }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header">Message</div>
                <div class="card-body">
                    <p class="mb-0" style="white-space: pre-line;">{{ $contactMessage->message }}</p>
                </div>
                <div class="card-footer bg-white d-flex flex-wrap gap-2">
                    <a href="mailto:{{ $contactMessage->email }}?subject={{ rawurlencode('Re: ' . $contactMessage->topicLabel()) }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-reply me-1"></i>Reply by email
                    </a>
                    @if ($waDigits)
                        <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-whatsapp me-1"></i>WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">Sender</div>
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-4 text-muted fw-normal">Name</dt><dd class="col-8 fw-semibold">{{ $contactMessage->name }}</dd>
                        <dt class="col-4 text-muted fw-normal">Email</dt><dd class="col-8"><a href="mailto:{{ $contactMessage->email }}">{{ $contactMessage->email }}</a></dd>
                        <dt class="col-4 text-muted fw-normal">Phone</dt><dd class="col-8">{{ $contactMessage->phone ?: '—' }}</dd>
                        <dt class="col-4 text-muted fw-normal">Account</dt>
                        <dd class="col-8">
                            @if ($contactMessage->user)
                                <a href="{{ route('admin.users.show', $contactMessage->user) }}">{{ $contactMessage->user->name }}</a>
                                <span class="text-muted">({{ $contactMessage->user->role }})</span>
                            @else
                                Guest
                            @endif
                        </dd>
                        <dt class="col-4 text-muted fw-normal">Received</dt><dd class="col-8">{{ $contactMessage->created_at?->format('d M Y, H:i') }}</dd>
                        <dt class="col-4 text-muted fw-normal">IP</dt><dd class="col-8 mb-0">{{ $contactMessage->ip_address ?: '—' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Status</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.contact-messages.status', $contactMessage) }}" class="d-flex gap-2 mb-3">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="form-select form-select-sm">
                            @foreach (\App\Models\ContactMessage::STATUSES as $st)
                                <option value="{{ $st }}" @selected($contactMessage->status === $st)>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-primary btn-sm">Update</button>
                    </form>
                    <form method="POST" action="{{ route('admin.contact-messages.destroy', $contactMessage) }}"
                          data-swal-confirm="This enquiry will be permanently deleted." data-swal-title="Delete enquiry?" data-swal-confirm-text="Delete">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-trash me-1"></i>Delete enquiry</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
