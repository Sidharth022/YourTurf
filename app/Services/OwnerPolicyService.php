<?php

namespace App\Services;

use App\Models\Owner;
use App\Models\Turf;
use Illuminate\Support\Collection;

/**
 * Resolves what a venue owner's public policy pages show: the owner's own text
 * when written, otherwise a standard starter policy filled with their details.
 */
class OwnerPolicyService
{
    /** Venues of this owner that the public can see. */
    public function publicVenues(Owner $owner): Collection
    {
        return $owner->turfs()
            ->publishedForPublic()
            ->orderBy('name')
            ->get();
    }

    /** HTML shown on the public page (owner-written or the standard template). */
    public function html(Owner $owner, string $policy, ?Collection $venues = null): string
    {
        return $owner->policyHtml($policy) ?? $this->defaultHtml($owner, $policy, $venues);
    }

    /** Standard template, also offered to owners as a starting point in the editor. */
    public function defaultHtml(Owner $owner, string $policy, ?Collection $venues = null): string
    {
        abort_unless(isset(Owner::POLICIES[$policy]), 404);

        $venues ??= $owner->turfs()->orderBy('name')->get();

        return trim(view('policies.defaults.' . $policy, $this->context($owner, $venues))->render());
    }

    /** @return array<string, mixed> */
    private function context(Owner $owner, Collection $venues): array
    {
        $hours = $venues
            ->map(fn (Turf $t) => (int) ($t->cancellation_hours ?? 4))
            ->unique()
            ->values();

        $cutoff = match (true) {
            $hours->count() === 1 => $hours->first() . ' hours before the booked slot starts',
            default => 'before the cancellation cut-off shown on the venue\'s booking page',
        };

        $location = collect([$owner->city, $owner->state])->filter()->implode(', ');

        return [
            'business' => $owner->business_name ?: 'the venue',
            'email' => $owner->email ?: $owner->user?->email,
            'phone' => $owner->phone,
            'address' => collect([$owner->address, $location])->filter()->implode(', '),
            'jurisdiction' => $owner->city ?: ($owner->state ?: 'India'),
            'venueNames' => $venues->pluck('name')->filter()->values(),
            'venueSuffix' => $venues->isNotEmpty() ? ' (' . $venues->pluck('name')->filter()->implode(', ') . ')' : '',
            'cutoff' => $cutoff,
            'platform' => setting('site_name', 'YourTurf'),
            'platformTermsUrl' => route('legal.terms'),
            'platformPrivacyUrl' => route('legal.privacy'),
            'platformRefundUrl' => route('legal.refund'),
        ];
    }
}
