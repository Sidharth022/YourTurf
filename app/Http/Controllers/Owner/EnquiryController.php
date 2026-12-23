<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\TurfInquiry;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Inbox for visitor enquiries sent from the owner's turf microsites.
 */
class EnquiryController extends Controller
{
    use HandlesOwnerContext;

    public const STATUSES = ['new', 'read', 'replied', 'archived'];

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $turfs = $owner->turfs()->orderBy('name')->get(['id', 'name']);

        // Opening from a notification marks that enquiry as read.
        $highlightId = $request->integer('highlight') ?: null;
        if ($highlightId) {
            $owner->inquiries()->whereKey($highlightId)->where('status', 'new')->update(['status' => 'read']);
        }

        $query = $owner->inquiries()->with('turf:id,name,slug')->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if ($request->filled('turf_id') && $request->turf_id !== 'all') {
            $query->where('turf_id', $request->integer('turf_id'));
        }

        if ($request->filled('status') && in_array($request->status, self::STATUSES, true)) {
            $query->where('status', $request->status);
        }

        $enquiries = $query->paginate(15)->withQueryString();
        $newCount = $owner->inquiries()->where('status', 'new')->count();

        return view('owner.enquiries.index', compact('enquiries', 'turfs', 'newCount', 'highlightId'));
    }

    public function updateStatus(Request $request, TurfInquiry $enquiry): RedirectResponse|JsonResponse
    {
        $this->authorizeOwnerRecord($enquiry);

        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        $enquiry->update(['status' => $validated['status']]);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => 'Enquiry marked as '.$validated['status'].'.']);
        }

        return back()->with('success', 'Enquiry marked as '.$validated['status'].'.');
    }
}
