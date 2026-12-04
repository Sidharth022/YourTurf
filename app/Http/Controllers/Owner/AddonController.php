<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveAddonRequest;
use App\Models\TurfAddon;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AddonController extends Controller
{
    use HandlesOwnerContext;

    public function index(): View
    {
        $owner = $this->owner();
        $turfs = $owner->turfs()->orderBy('name')->get(['id', 'name']);

        $addons = $owner->addons()
            ->with('turf:id,name')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('owner.addons.index', compact('owner', 'turfs', 'addons'));
    }

    public function store(SaveAddonRequest $request): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $request->validated();

        $turfId = ! empty($validated['turf_id']) ? (int) $validated['turf_id'] : null;
        if ($turfId) {
            $owner->turfs()->findOrFail($turfId);
        }

        $addon = TurfAddon::create([
            'owner_id' => $owner->id,
            'turf_id' => $turfId,
            'name' => $validated['name'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'pricing_type' => $validated['pricing_type'],
            'max_quantity' => (int) $validated['max_quantity'],
            'is_available' => $request->has('is_available') ? $request->boolean('is_available') : true,
            'sort_order' => (int) ($owner->addons()->max('sort_order') ?? 0) + 1,
        ]);

        activity_log('turf_addon.created', "Added booking add-on {$addon->name}", $addon);

        return back()->with('success', "Add-on '{$addon->name}' saved.");
    }

    public function update(SaveAddonRequest $request, TurfAddon $addon): RedirectResponse
    {
        $this->authorizeOwnerRecord($addon);
        $owner = $this->owner();
        $validated = $request->validated();

        $turfId = ! empty($validated['turf_id']) ? (int) $validated['turf_id'] : null;
        if ($turfId) {
            $owner->turfs()->findOrFail($turfId);
        }

        $addon->update([
            'turf_id' => $turfId,
            'name' => $validated['name'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'pricing_type' => $validated['pricing_type'],
            'max_quantity' => (int) $validated['max_quantity'],
            'is_available' => $request->boolean('is_available'),
        ]);

        activity_log('turf_addon.updated', "Updated add-on {$addon->name}", $addon);

        return back()->with('success', "Add-on '{$addon->name}' updated.");
    }

    public function toggle(TurfAddon $addon): RedirectResponse
    {
        $this->authorizeOwnerRecord($addon);
        $addon->update(['is_available' => ! $addon->is_available]);

        return back()->with('success', "Add-on '{$addon->name}' marked " . ($addon->is_available ? 'available' : 'unavailable') . '.');
    }

    public function destroy(TurfAddon $addon): RedirectResponse
    {
        $this->authorizeOwnerRecord($addon);
        $name = $addon->name;
        $addon->delete();

        activity_log('turf_addon.deleted', "Deleted add-on {$name}", $addon);

        return back()->with('success', "Add-on '{$name}' removed.");
    }
}
