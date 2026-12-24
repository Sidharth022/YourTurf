<?php

namespace App\Services;

use App\Models\Owner;

/**
 * Works out how much of an owner's account setup is done, as a weighted checklist that adds up to 100%.
 *
 * Shown in the owner sidebar on every page and as a checklist on the dashboard until it reaches 100%.
 * Results are kept for the rest of the request, because the sidebar and the dashboard both ask for them.
 */
class OwnerProfileCompletionService
{
    /** @var array<int, array<string, mixed>> */
    private array $memo = [];

    /**
     * @return array{percent:int, done_count:int, total_count:int, complete:bool, steps:array<int, array<string, mixed>>, next:?array<string, mixed>}
     */
    public function for(Owner $owner): array
    {
        return $this->memo[$owner->getKey()] ??= $this->compute($owner);
    }

    public function forget(Owner $owner): void
    {
        unset($this->memo[$owner->getKey()]);
    }

    /**
     * @return array{percent:int, done_count:int, total_count:int, complete:bool, steps:array<int, array<string, mixed>>, next:?array<string, mixed>}
     */
    private function compute(Owner $owner): array
    {
        $turfs = $owner->turfs()->get(['id', 'slug', 'status', 'is_draft', 'featured_image', 'banner_image', 'gallery_images']);
        $submitted = $turfs->filter(fn ($t) => ! $t->is_draft && $t->status !== 'draft');
        $draft = $turfs->first(fn ($t) => $t->is_draft || $t->status === 'draft');
        $approved = $turfs->where('status', 'approved');
        $pending = $submitted->where('status', 'pending');
        $withPhotos = $turfs->first(fn ($t) => filled($t->banner_image) || filled($t->featured_image)
            || collect($t->gallery_images ?? [])->filter(fn ($p) => is_string($p) && trim($p) !== '')->isNotEmpty());
        $photoTarget = $approved->first() ?? $submitted->first() ?? $turfs->first();

        $profileUrl = route('owner.profile.edit');

        $steps = [
            [
                'key' => 'business_details',
                'label' => 'Add your business details',
                'hint' => 'Business name, email, phone, address and city.',
                'weight' => 10,
                'done' => filled($owner->business_name) && filled($owner->email) && filled($owner->phone)
                    && filled($owner->address) && filled($owner->city),
                'url' => $profileUrl,
                'action' => 'Complete details',
            ],
            [
                'key' => 'phone_verified',
                'label' => 'Verify your mobile number',
                'hint' => 'A verified number lets your turfs go live without waiting for admin approval.',
                'weight' => 15,
                'done' => $owner->phone_verified_at !== null,
                'url' => $profileUrl,
                'action' => 'Verify with OTP',
            ],
            [
                'key' => 'logo',
                'label' => 'Upload your business logo',
                'hint' => 'Shown on your venue website and policy pages.',
                'weight' => 5,
                'done' => filled($owner->logo),
                'url' => $profileUrl,
                'action' => 'Upload logo',
            ],
            [
                'key' => 'bio',
                'label' => 'Write a short “About us”',
                'hint' => 'Two or three lines about your venue for players.',
                'weight' => 5,
                'done' => filled($owner->bio),
                'url' => $profileUrl,
                'action' => 'Add about us',
            ],
            [
                'key' => 'turf_added',
                'label' => 'Add your first turf',
                'hint' => $draft ? 'You have a draft turf — finish the setup wizard and submit it.' : 'Add timings, prices and grounds in the setup wizard.',
                'weight' => 15,
                'done' => $submitted->isNotEmpty(),
                'url' => $draft ? route('owner.turfs.wizard.edit', $draft) : route('owner.turfs.wizard.create'),
                'action' => $draft ? 'Finish draft' : 'Add turf',
            ],
            [
                'key' => 'turf_live',
                'label' => 'Get a turf approved and live',
                'hint' => $pending->isNotEmpty()
                    ? 'Your turf is waiting for admin approval. Verifying your mobile number speeds this up.'
                    : 'Once a turf is approved, players can find and book it.',
                'weight' => 15,
                'done' => $approved->isNotEmpty(),
                'url' => route('owner.turfs.index'),
                'action' => $pending->isNotEmpty() ? 'View status' : 'View turfs',
            ],
            [
                'key' => 'turf_photos',
                'label' => 'Add photos of your turf',
                'hint' => 'A banner or gallery photo gets far more bookings than an empty page.',
                'weight' => 10,
                'done' => $withPhotos !== null,
                'url' => $photoTarget ? route('owner.turfs.customize', $photoTarget) : route('owner.turfs.wizard.create'),
                'action' => 'Add photos',
            ],
            [
                'key' => 'payout_details',
                'label' => 'Add bank and PAN details',
                'hint' => 'Needed to withdraw your booking earnings to your bank.',
                'weight' => 15,
                'done' => filled($owner->pan_number) && filled($owner->bank_account_holder)
                    && filled($owner->bank_account_number) && filled($owner->bank_ifsc),
                'url' => route('owner.wallet.index'),
                'action' => 'Add payout details',
            ],
            [
                'key' => 'policies',
                'label' => 'Publish your venue policies',
                'hint' => 'Save your Terms, Privacy and Refund policies — the standard template takes one click each.',
                'weight' => 10,
                'done' => collect(array_keys(Owner::POLICIES))->every(fn ($p) => $owner->policyHtml($p) !== null),
                'url' => route('owner.policies.edit'),
                'action' => 'Set up policies',
            ],
        ];

        $percent = (int) collect($steps)->where('done', true)->sum('weight');
        $doneCount = collect($steps)->where('done', true)->count();

        return [
            'percent' => min(100, $percent),
            'done_count' => $doneCount,
            'total_count' => count($steps),
            'complete' => $percent >= 100,
            'steps' => $steps,
            'next' => collect($steps)->firstWhere('done', false),
        ];
    }
}
