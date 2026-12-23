<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Inbox for general enquiries submitted from the main website contact form.
 */
class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $query = ContactMessage::query()->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if ($request->filled('topic') && array_key_exists($request->topic, ContactMessage::TOPICS)) {
            $query->where('topic', $request->topic);
        }

        if ($request->filled('status') && in_array($request->status, ContactMessage::STATUSES, true)) {
            $query->where('status', $request->status);
        }

        $messages = $query->paginate(20)->withQueryString();
        $newCount = ContactMessage::query()->where('status', 'new')->count();

        return view('admin.contact-messages.index', compact('messages', 'newCount'));
    }

    public function show(ContactMessage $contactMessage): View
    {
        $contactMessage->markRead();
        $contactMessage->loadMissing('user');

        return view('admin.contact-messages.show', compact('contactMessage'));
    }

    public function updateStatus(Request $request, ContactMessage $contactMessage): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(ContactMessage::STATUSES)],
        ]);

        $contactMessage->update(['status' => $validated['status']]);

        activity_log('admin.contact.status', "Website enquiry #{$contactMessage->id} marked {$validated['status']}", $contactMessage);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => 'Enquiry marked as '.$validated['status'].'.']);
        }

        return back()->with('success', 'Enquiry marked as '.$validated['status'].'.');
    }

    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->delete();

        activity_log('admin.contact.deleted', "Website enquiry #{$contactMessage->id} deleted");

        return redirect()->route('admin.contact-messages.index')->with('success', 'Enquiry deleted.');
    }
}
