<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreGroundRequest;
use App\Http\Requests\Owner\UpdateTurfCustomizationRequest;
use App\Models\Ground;
use App\Models\Turf;
use App\Services\Booking\SlotAvailabilityService;
use App\Traits\HandlesOwnerContext;
use App\Traits\HandlesTurfCustomization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TurfController extends Controller
{
    use HandlesOwnerContext, HandlesTurfCustomization;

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
            'inquiries' => fn ($q) => $q->latest('id')->take(10),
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

    public function editCustomization(Turf $turf): View
    {
        $this->authorizeOwnerRecord($turf);
        $owner = $this->owner();
        $turf->load(['inquiries' => fn ($q) => $q->latest('id')->take(10)]);

        return view('owner.turfs.customize', compact('owner', 'turf'));
    }

    public function updateCustomization(UpdateTurfCustomizationRequest $request, Turf $turf): RedirectResponse
    {
        $this->authorizeOwnerRecord($turf);
        $validated = $request->validated();

        $attributes = $this->buildCustomizationAttributes($request, $validated, $turf);
        if (array_key_exists('map_link', $validated)) {
            $attributes['map_link'] = $validated['map_link'];
        }

        $turf->update($attributes);

        activity_log('turf.customization_updated', "Updated page customization for {$turf->name}", $turf);

        return redirect()
            ->route('owner.turfs.customize', $turf)
            ->with('success', "Page customization saved for '{$turf->name}'.");
    }

    public function updatePaymentRules(Request $request, Turf $turf): RedirectResponse
    {
        $this->authorizeOwnerRecord($turf);
        $minFloor = max(0, min(100, (int) setting('min_on_arrival_percent', 0)));

        $validated = $request->validate([
            'advance_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'on_arrival_min_percent' => ['required', 'integer', "min:{$minFloor}", 'max:100'],
            'online_payment_enabled' => ['nullable', 'boolean'],
            'offline_payment_enabled' => ['nullable', 'boolean'],
        ], [
            'on_arrival_min_percent.min' => "Platform policy requires at least {$minFloor}% online deposit on Pay-at-Turf bookings to protect commission settlements.",
        ]);

        $onlineEnabled = $request->has('online_payment_enabled') ? $request->boolean('online_payment_enabled') : true;
        $offlineEnabled = $request->has('offline_payment_enabled') ? $request->boolean('offline_payment_enabled') : false;

        if (! $onlineEnabled && ! $offlineEnabled) {
            return back()->withErrors(['online_payment_enabled' => 'Enable at least one payment mode (Online or Pay on Arrival).']);
        }

        $turf->update([
            'advance_percent' => (int) $validated['advance_percent'],
            'on_arrival_min_percent' => (int) $validated['on_arrival_min_percent'],
            'online_payment_enabled' => $onlineEnabled,
            'offline_payment_enabled' => $offlineEnabled,
        ]);

        activity_log(
            'turf.payment_rules_updated',
            "Updated payment rules for {$turf->name} (Advance {$turf->advance_percent}%, On-Arrival Deposit {$turf->on_arrival_min_percent}%)",
            $turf
        );

        return redirect()
            ->route('owner.turfs.show', $turf)
            ->with('success', "Payment rules saved! On-arrival minimum deposit set to {$turf->on_arrival_min_percent}%.");
    }
}
