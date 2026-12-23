<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateOwnerPoliciesRequest;
use App\Models\Owner;
use App\Services\OwnerPolicyService;
use App\Support\PolicyHtmlSanitizer;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Owner panel: write the business-wide Terms, Privacy and Refund & Return policies
 * shown on every venue website footer and in the booking flow.
 */
class PolicyController extends Controller
{
    use HandlesOwnerContext;

    public function edit(OwnerPolicyService $policies): View
    {
        $owner = $this->owner();
        $venues = $owner->turfs()->orderBy('name')->get();

        $templates = collect(array_keys(Owner::POLICIES))
            ->mapWithKeys(fn (string $key) => [$key => $policies->defaultHtml($owner, $key, $venues)])
            ->all();

        return view('owner.policies.edit', [
            'owner' => $owner,
            'policies' => Owner::POLICIES,
            'templates' => $templates,
            'hasLiveVenue' => $policies->publicVenues($owner)->isNotEmpty(),
        ]);
    }

    public function update(UpdateOwnerPoliciesRequest $request, PolicyHtmlSanitizer $sanitizer): RedirectResponse
    {
        $owner = $this->owner();
        $changed = [];

        foreach (Owner::POLICIES as $policy) {
            $column = $policy['column'];
            $clean = $sanitizer->clean($request->validated($column));

            if ($clean !== $owner->{$column}) {
                $owner->{$column} = $clean;
                $owner->{$policy['updated']} = $clean === null ? null : now();
                $changed[] = $policy['title'];
            }
        }

        if ($changed === []) {
            return back()->with('info', 'No changes to save.');
        }

        $owner->save();

        activity_log(
            'owner.policies.updated',
            'Updated venue policies: ' . implode(', ', $changed),
            $owner,
            $owner->id
        );

        return back()->with('success', 'Saved: ' . implode(', ', $changed) . '.');
    }
}
