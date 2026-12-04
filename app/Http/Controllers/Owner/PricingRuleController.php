<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SavePricingRuleRequest;
use App\Models\Turf;
use App\Models\TurfPricingRule;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;

class PricingRuleController extends Controller
{
    use HandlesOwnerContext;

    public function store(SavePricingRuleRequest $request, Turf $turf): RedirectResponse
    {
        $this->authorizeOwnerRecord($turf);
        $owner = $this->owner();
        $validated = $request->validated();

        $rule = TurfPricingRule::create([
            'owner_id' => $owner->id,
            'turf_id' => $turf->id,
            'name' => $validated['name'],
            'day_type' => $validated['day_type'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'rate_30min' => $validated['rate_30min'],
            'priority' => (int) ($validated['priority'] ?? 10),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        activity_log('pricing_rule.created', "Added pricing rule {$rule->name} on {$turf->name}", $rule);

        return back()->with('success', "Pricing rule '{$rule->name}' added.");
    }

    public function destroy(Turf $turf, TurfPricingRule $rule): RedirectResponse
    {
        $this->authorizeOwnerRecord($turf);
        $this->authorizeOwnerRecord($rule);
        abort_unless((int) $rule->turf_id === (int) $turf->id, 404);

        $name = $rule->name;
        $rule->delete();

        activity_log('pricing_rule.deleted', "Removed pricing rule {$name} on {$turf->name}", $turf);

        return back()->with('success', "Pricing rule '{$name}' removed.");
    }
}
