<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Turf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TurfController extends Controller
{
    public function index(Request $request): View
    {
        $query = Turf::with(['owner.user'])
            ->withCount(['grounds', 'bookings'])
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($oq) => $oq->where('business_name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $turfs = $query->paginate(12)->withQueryString();

        $counts = [
            'all' => Turf::count(),
            'pending' => Turf::where('status', 'pending')->count(),
            'approved' => Turf::where('status', 'approved')->count(),
            'rejected' => Turf::where('status', 'rejected')->count(),
            'draft' => Turf::where('status', 'draft')->count(),
        ];

        return view('admin.turfs.index', compact('turfs', 'counts'));
    }

    public function show(Turf $turf): View
    {
        $turf->load(['owner.user', 'grounds', 'services', 'pricingRules']);

        return view('admin.turfs.show', compact('turf'));
    }

    public function approve(Turf $turf): RedirectResponse
    {
        $turf->update([
            'status' => 'approved',
            'is_draft' => false,
            'rejection_reason' => null,
        ]);

        activity_log('admin.turf.approved', "Approved turf {$turf->name}", $turf, $turf->owner_id);

        return back()->with('success', "Turf '{$turf->name}' approved and published to the public directory.");
    }

    public function reject(Request $request, Turf $turf): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $turf->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        activity_log('admin.turf.rejected', "Rejected turf {$turf->name}: {$validated['rejection_reason']}", $turf, $turf->owner_id);

        return back()->with('warning', "Turf '{$turf->name}' marked as rejected.");
    }

    public function toggleStatus(Turf $turf): RedirectResponse
    {
        $nextStatus = $turf->status === 'approved' ? 'inactive' : 'approved';
        $turf->update([
            'status' => $nextStatus,
            'is_draft' => false,
            'rejection_reason' => $nextStatus === 'approved' ? null : $turf->rejection_reason,
        ]);

        activity_log('admin.turf.status', "Changed turf {$turf->name} status to {$nextStatus}", $turf, $turf->owner_id);

        return back()->with('success', "Turf '{$turf->name}' status updated to " . ucfirst($nextStatus) . '.');
    }

    public function destroy(Turf $turf): RedirectResponse
    {
        $name = $turf->name;
        $ownerId = $turf->owner_id;
        $turf->delete();

        activity_log('admin.turf.deleted', "Archived turf {$name}", $turf, $ownerId);

        return redirect()->route('admin.turfs.index')->with('success', "Turf '{$name}' moved to trash.");
    }
}
