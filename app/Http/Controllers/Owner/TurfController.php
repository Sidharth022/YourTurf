<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreGroundRequest;
use App\Models\Ground;
use App\Models\Turf;
use App\Services\Booking\SlotAvailabilityService;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TurfController extends Controller
{
    use HandlesOwnerContext;

    public function __construct(protected SlotAvailabilityService $availability) {}

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $plan = owner_active_plan($owner);

        $query = $owner->turfs()->withCount(['grounds', 'services'])->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $turfs = $query->paginate(10)->withQueryString();
        $turfCount = $owner->turfs()->count();
        $turfQuotaReached = plan_limit_reached('turfs', $turfCount, $owner);

        return view('owner.turfs.index', compact('owner', 'plan', 'turfs', 'turfCount', 'turfQuotaReached'));
    }

    public function show(Turf $turf): View
    {
        $this->authorizeOwnerRecord($turf);
        $owner = $this->owner();
        $plan = owner_active_plan($owner);

        $turf->load([
            'grounds' => fn ($q) => $q->latest('id'),
            'services' => fn ($q) => $q->latest('id'),
            'categories',
            'pricingRules',
        ]);

        $groundCount = $owner->grounds()->count();
        $groundQuotaReached = plan_limit_reached('grounds', $groundCount, $owner);
        $slotPreview = $this->availability->getSlotsForDate($turf, now()->addDay(), null, null, true);
        $previewSlots = $slotPreview['slots'] ?? [];
        $addons = $owner->addons()
            ->where(function ($q) use ($turf) {
                $q->whereNull('turf_id')->orWhere('turf_id', $turf->id);
            })
            ->orderBy('sort_order')
            ->get();

        return view('owner.turfs.show', compact('owner', 'plan', 'turf', 'groundCount', 'groundQuotaReached', 'previewSlots', 'addons'));
    }

    public function toggleStatus(Turf $turf): RedirectResponse
    {
        $this->authorizeOwnerRecord($turf);

        if (in_array($turf->status, ['draft', 'pending', 'rejected'], true)) {
            return back()->with('warning', 'Only approved or inactive turfs can toggle active listing visibility.');
        }

        $newStatus = $turf->status === 'approved' ? 'inactive' : 'approved';
        $turf->update(['status' => $newStatus]);

        activity_log('turf.status_toggled', "Marked turf {$turf->name} as {$newStatus}", $turf);

        return back()->with('success', "Turf status updated to " . ucfirst($newStatus) . '.');
    }

    public function destroy(Turf $turf): RedirectResponse
    {
        $this->authorizeOwnerRecord($turf);
        $name = $turf->name;
        $turf->delete();

        activity_log('turf.deleted', "Deleted turf {$name}", $turf);

        return redirect()->route('owner.turfs.index')->with('success', "Turf '{$name}' removed.");
    }

    public function storeGround(StoreGroundRequest $request, Turf $turf): RedirectResponse
    {
        $this->authorizeOwnerRecord($turf);
        $owner = $this->owner();

        if (plan_limit_reached('grounds', $owner->grounds()->count(), $owner)) {
            return redirect()->route('owner.subscription.index')
                ->with('warning', 'Ground limit reached on your current plan. Upgrade to add more grounds.');
        }

        $validated = $request->validated();
        $slug = $this->generateUniqueSlug(Ground::class, $validated['name'], $owner->id, null, true);

        $ground = Ground::create([
            'owner_id' => $owner->id,
            'turf_id' => $turf->id,
            'name' => $validated['name'],
            'slug' => $slug,
            'sport_type' => $validated['sport_type'],
            'surface_type' => $validated['surface_type'],
            'size_label' => $validated['size_label'] ?? null,
            'capacity' => $validated['capacity'],
            'slot_rate_30min' => $validated['slot_rate_30min'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        activity_log('ground.created', "Added ground {$ground->name} under {$turf->name}", $ground);

        return back()->with('success', "Ground '{$ground->name}' added cleanly.");
    }

    public function updateGround(StoreGroundRequest $request, Turf $turf, Ground $ground): RedirectResponse
    {
        $this->authorizeOwnerRecord($turf);
        $this->authorizeOwnerRecord($ground);
        abort_unless((int) $ground->turf_id === (int) $turf->id, 404);

        $validated = $request->validated();
        $ground->update([
            'name' => $validated['name'],
            'sport_type' => $validated['sport_type'],
            'surface_type' => $validated['surface_type'],
            'size_label' => $validated['size_label'] ?? null,
            'capacity' => $validated['capacity'],
            'slot_rate_30min' => $validated['slot_rate_30min'],
            'is_active' => $request->boolean('is_active'),
        ]);

        activity_log('ground.updated', "Updated ground {$ground->name}", $ground);

        return back()->with('success', "Ground '{$ground->name}' updated.");
    }

    public function destroyGround(Turf $turf, Ground $ground): RedirectResponse
    {
        $this->authorizeOwnerRecord($turf);
        $this->authorizeOwnerRecord($ground);
        abort_unless((int) $ground->turf_id === (int) $turf->id, 404);

        $name = $ground->name;
        $ground->delete();

        activity_log('ground.deleted', "Deleted ground {$name}", $ground);

        return back()->with('success', "Ground '{$name}' deleted.");
    }
}
