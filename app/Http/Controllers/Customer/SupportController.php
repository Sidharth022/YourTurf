<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreSupportTicketRequest;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\Turf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $query = $user->supportTickets()
            ->with(['turf', 'messages'])
            ->withCount('messages')
            ->latest('id');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $tickets = $query->paginate(12)->withQueryString();
        $turfs = Turf::where('status', 'approved')->orderBy('name')->get();

        $summary = [
            'total' => $user->supportTickets()->count(),
            'open' => $user->supportTickets()->whereIn('status', ['open', 'in_progress'])->count(),
            'resolved' => $user->supportTickets()->whereIn('status', ['resolved', 'closed'])->count(),
        ];

        return view('customer.support.index', compact('user', 'tickets', 'turfs', 'summary'));
    }

    public function store(StoreSupportTicketRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $turf = ! empty($validated['turf_id']) ? Turf::find($validated['turf_id']) : null;
        $attachmentPath = $request->hasFile('attachment')
            ? $request->file('attachment')->store('support/attachments', 'public')
            : null;

        $ticket = DB::transaction(function () use ($user, $validated, $turf, $attachmentPath): SupportTicket {
            $sequence = ((int) SupportTicket::withTrashed()->max('id')) + 4101;
            do {
                $ticketNumber = 'TKT-' . now()->format('Y') . '-' . $sequence++;
            } while (SupportTicket::withTrashed()->where('ticket_number', $ticketNumber)->exists());

            $ticket = SupportTicket::create([
                'ticket_number' => $ticketNumber,
                'user_id' => $user->id,
                'turf_id' => $turf?->id,
                'owner_id' => $turf?->owner_id,
                'subject' => $validated['subject'],
                'category' => $validated['category'],
                'priority' => $validated['priority'],
                'status' => 'open',
                'last_reply_at' => now(),
            ]);

            SupportMessage::create([
                'support_ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_role' => 'customer',
                'message' => $validated['message'],
                'attachment_path' => $attachmentPath,
            ]);

            return $ticket;
        });

        activity_log('support.created', "Created support ticket {$ticket->ticket_number}", $ticket, $turf?->owner_id);

        return redirect()->route('customer.support.show', $ticket)
            ->with('success', "Support ticket {$ticket->ticket_number} submitted.");
    }

    public function show(SupportTicket $ticket): View
    {
        abort_unless((int) $ticket->user_id === Auth::id(), 403);
        $ticket->load(['turf', 'messages.user']);

        return view('customer.support.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:3000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $attachmentPath = $request->hasFile('attachment')
            ? $request->file('attachment')->store('support/attachments', 'public')
            : null;

        SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'sender_role' => 'customer',
            'message' => $validated['message'],
            'attachment_path' => $attachmentPath,
        ]);

        $ticket->update([
            'status' => $ticket->status === 'closed' ? 'open' : $ticket->status,
            'last_reply_at' => now(),
        ]);

        activity_log('support.replied', "Customer replied on {$ticket->ticket_number}", $ticket, $ticket->owner_id);

        return back()->with('success', 'Reply sent.');
    }

    public function close(SupportTicket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === Auth::id(), 403);
        $ticket->update(['status' => 'closed']);

        activity_log('support.closed', "Customer closed {$ticket->ticket_number}", $ticket, $ticket->owner_id);

        return back()->with('success', "Ticket {$ticket->ticket_number} closed.");
    }
}
