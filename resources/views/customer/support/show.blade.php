@extends('layouts.dashboard')

@section('title', 'Ticket ' . $ticket->ticket_number)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('customer.support.index') }}">Support Tickets</a></li><li class="breadcrumb-item active">{{ $ticket->ticket_number }}</li></ol></nav>
            <h1 class="h3 mb-0">{{ $ticket->subject }}</h1>
            <p class="small text-muted mb-0">
                <code>{{ $ticket->ticket_number }}</code> &bull; {{ $ticket->category }}
                @if ($ticket->turf)
                    &bull; {{ $ticket->turf->name }}
                @endif
            </p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge badge-{{ $ticket->status === 'open' ? 'pending' : ($ticket->status === 'in_progress' ? 'confirmed' : ($ticket->status === 'resolved' ? 'completed' : 'draft')) }}">
                {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
            </span>
            @if ($ticket->status !== 'closed')
                <form method="POST" action="{{ route('customer.support.close', $ticket) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Close Ticket</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card mx-auto" style="max-width: 820px;">
        <div class="card-header">Conversation Thread</div>
        <div class="card-body p-4 d-grid gap-3">
            @foreach ($ticket->messages as $msg)
                @php $isMe = $msg->sender_role === 'customer'; @endphp
                <div class="p-3 rounded-3 border {{ $isMe ? 'bg-light ms-auto' : 'bg-white' }}" style="max-width: 85%;">
                    <div class="d-flex justify-content-between align-items-center gap-3 small mb-1">
                        <strong class="{{ $isMe ? 'text-dark' : 'text-success' }}">
                            {{ $isMe ? ($msg->user?->name ?? 'You') : (ucfirst($msg->sender_role) . ' Support') }}
                        </strong>
                        <span class="text-muted">{{ $msg->created_at?->format('d M Y, H:i') }}</span>
                    </div>
                    <p class="small mb-0">{{ $msg->message }}</p>
                    @if ($msg->attachment_path)
                        <div class="mt-2 pt-2 border-top small">
                            <a href="{{ asset('storage/' . $msg->attachment_path) }}" target="_blank">
                                <i class="bi bi-paperclip me-1"></i>View Attachment
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="card-footer p-3">
            <form method="POST" action="{{ route('customer.support.reply', $ticket) }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-2">
                    <textarea name="message" class="form-control form-control-sm" rows="3" placeholder="Write your follow-up message..." required></textarea>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <input type="file" name="attachment" class="form-control form-control-sm" style="max-width: 280px;">
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-send me-1"></i>Send Reply
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
