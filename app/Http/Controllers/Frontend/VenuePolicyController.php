<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Services\OwnerPolicyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public, owner-level policy pages (shared by all of the owner's venues):
 * /venues/{owner}/terms, /venues/{owner}/privacy-policy, /venues/{owner}/refund-policy
 */
class VenuePolicyController extends Controller
{
    public function show(Request $request, OwnerPolicyService $policies, Owner $owner, string $policy): View
    {
        abort_unless(isset(Owner::POLICIES[$policy]), 404);

        $venues = $policies->publicVenues($owner);

        // Only owners with a live venue get public policy pages. The owner
        // (and admins) can still preview them before going live.
        $user = $request->user();
        $canPreview = $user && ($user->isAdmin() || (int) $user->owner?->id === (int) $owner->id);
        abort_if($venues->isEmpty() && ! $canPreview, 404);

        $fromVenue = $request->filled('venue')
            ? $venues->firstWhere('slug', (string) $request->query('venue'))
            : null;

        $nav = collect(Owner::POLICIES)->map(fn (array $p, string $key) => [
            'label' => $p['title'],
            'icon' => $p['icon'],
            'url' => route('venue.policy', array_filter(['owner' => $owner->slug, 'policy' => $key, 'venue' => $fromVenue?->slug])),
            'active' => $key === $policy,
        ])->values();

        $isDefault = $owner->policyHtml($policy) === null;

        return view('frontend.legal.page', [
            'docTitle' => Owner::POLICIES[$policy]['title'],
            'docKicker' => $owner->business_name,
            'docIntro' => $venues->isNotEmpty()
                ? 'Applies to bookings at ' . $venues->pluck('name')->implode(', ') . '.'
                : null,
            'updatedAt' => $owner->policyUpdatedAt($policy),
            'nav' => $nav,
            'navHeading' => 'Venue policies',
            'contentView' => null,
            'contentHtml' => $policies->html($owner, $policy, $venues),
            'contentData' => [],
            'owner' => $owner,
            'venues' => $venues,
            'fromVenue' => $fromVenue,
            'isDefault' => $isDefault,
        ]);
    }
}
