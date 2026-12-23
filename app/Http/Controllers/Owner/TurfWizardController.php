<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveTurfWizardRequest;
use App\Models\Ground;
use App\Models\Turf;
use App\Models\TurfCategory;
use App\Services\OwnerVerificationService;
use App\Traits\HandlesOwnerContext;
use App\Traits\HandlesTurfCustomization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TurfWizardController extends Controller
{
    use HandlesOwnerContext, HandlesTurfCustomization;

    public function create(): View|RedirectResponse
    {
        $owner = $this->owner();

        $turf = new Turf([
            'ground_type' => 'Artificial Grass',
            'capacity' => 18,
            'sports' => ['Box Cricket', 'Football 5v5'],
            'amenities' => ['Floodlights', 'Parking', 'Washroom', 'Drinking Water'],
            'open_247' => false,
            'weekly_hours' => Turf::defaultWeeklyHours(),
            'closed_dates' => [],
            'base_rate_30min' => 800,
            'peak_rate_30min' => 1200,
            'weekend_rate_30min' => 1000,
            'peak_start_hour' => 18,
            'peak_end_hour' => 22,
            'special_discount_percent' => 10,
            'special_offer_rule' => '10% off on morning bookings between 06:00 and 10:00',
            'advance_percent' => 50,
            'on_arrival_min_percent' => 10,
            'cancellation_hours' => 4,
            'max_advance_days' => 30,
            'min_slots' => 1,
            'slot_interval_minutes' => 30,
            'min_booking_minutes' => 30,
            'hold_minutes' => 10,
            'auto_confirm' => true,
            'online_payment_enabled' => true,
            'offline_payment_enabled' => true,
            'primary_color' => '#0F7B56',
            'secondary_color' => '#0D1912',
            'wizard_step' => 1,
        ]);

        $categories = TurfCategory::ensureDefaultsForOwner($owner);

        return view('owner.turfs.wizard', compact('owner', 'turf', 'categories'));
    }

    public function edit(Turf $turf): View
    {
        $this->authorizeOwnerRecord($turf);
        $owner = $this->owner();
        $categories = TurfCategory::ensureDefaultsForOwner($owner);
        $turf->loadMissing(['categories', 'pricingRules', 'addons']);

        return view('owner.turfs.wizard', compact('owner', 'turf', 'categories'));
    }

    public function save(
        SaveTurfWizardRequest $request,
        OwnerVerificationService $verificationService,
        ?Turf $turf = null
    ): RedirectResponse
    {
        $owner = $this->owner()->load('user');

        if ($turf) {
            $this->authorizeOwnerRecord($turf);
        }

        $validated = $request->validated();
        $isDraft = ($validated['save_action'] ?? 'submit') === 'draft';

        $closedDates = [];
        if (! empty($validated['closed_dates_json'])) {
            $decoded = json_decode($validated['closed_dates_json'], true);
            if (is_array($decoded)) {
                $closedDates = array_values(array_filter($decoded, fn ($row) => ! empty($row['date'])));
            }
        }

        $weeklyHours = $this->normalizeWeeklyHours($validated['weekly_hours'] ?? [], $request->boolean('open_247'));
        $planFloorOnArrival = max(0, min(100, (int) setting('min_on_arrival_percent', 0)));

        $publishDecision = $isDraft
            ? ['status' => 'draft', 'auto_approved' => false, 'reason' => null]
            : $verificationService->evaluateTurfSubmission(
                $owner,
                $turf,
                $validated['city'] ?? null,
                $validated['address'] ?? null,
                $validated['map_link'] ?? null
            );

        $locationFingerprint = Turf::makeLocationFingerprint($validated['city'] ?? null, $validated['address'] ?? null);

        $turf = DB::transaction(function () use (
            $owner,
            $turf,
            $validated,
            $request,
            $isDraft,
            $closedDates,
            $weeklyHours,
            $planFloorOnArrival,
            $publishDecision,
            $locationFingerprint
        ): Turf {
            if (! empty($validated['business_name'])) {
                $owner->update([
                    'business_name' => $validated['business_name'],
                    'email' => ($validated['business_email'] ?? null) ?: $owner->email,
                    'phone' => ($validated['business_phone'] ?? null) ?: $owner->phone,
                    'city' => ($validated['business_city'] ?? null) ?: $owner->city,
                    'state' => ($validated['business_state'] ?? null) ?: $owner->state,
                    'address' => ($validated['business_address'] ?? null) ?: $owner->address,
                ]);
            }

            $status = $publishDecision['status'];
            $autoApproved = $publishDecision['auto_approved'];
            $minArrivalPct = max(
                $planFloorOnArrival,
                (int) ($validated['on_arrival_min_percent'] ?? ($turf?->on_arrival_min_percent ?? 10))
            );

            $slotInterval = (int) ($validated['slot_interval_minutes'] ?? ($turf?->slot_interval_minutes ?: 30));
            $minSlots = max(1, (int) ($validated['min_slots'] ?? (isset($validated['min_booking_minutes']) ? max(1, (int) ceil($validated['min_booking_minutes'] / $slotInterval)) : 1)));
            $minBookingMinutes = max($slotInterval, (int) ($validated['min_booking_minutes'] ?? ($minSlots * $slotInterval)));

            $selectedCategoryIds = collect($validated['category_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->values();

            $ownedCategories = $selectedCategoryIds->isNotEmpty()
                ? $owner->categories()->whereIn('id', $selectedCategoryIds)->get()
                : collect();

            $sportsList = array_values(array_filter($validated['sports'] ?? []));
            if ($ownedCategories->isNotEmpty()) {
                $sportsList = array_values(array_unique(array_merge($sportsList, $ownedCategories->pluck('name')->all())));
            }

            $sportRules = [];
            foreach ((array) ($validated['sport_rules'] ?? []) as $sportName => $maxPlayers) {
                $cleanName = trim((string) $sportName);
                if ($cleanName !== '' && (int) $maxPlayers >= 2) {
                    $sportRules[$cleanName] = (int) $maxPlayers;
                }
            }
            foreach ($ownedCategories as $cat) {
                if (! isset($sportRules[$cat->name]) && $cat->default_max_players) {
                    $sportRules[$cat->name] = (int) $cat->default_max_players;
                }
            }

            $customizationAttributes = $this->buildCustomizationAttributes($request, $validated, $turf);

            $attributes = array_merge([
                'owner_id' => $owner->id,
                'name' => $validated['name'],
                'tagline' => $validated['tagline'] ?? null,
                'description' => $validated['description'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'pincode' => $validated['pincode'] ?? null,
                'map_link' => $validated['map_link'] ?? null,
                'location_fingerprint' => $locationFingerprint,
                'ground_type' => $validated['ground_type'],
                'capacity' => $validated['capacity'],
                'sports' => $sportsList,
                'sport_rules' => $sportRules ?: null,
                'amenities' => array_values($validated['amenities'] ?? []),
                'open_247' => $request->boolean('open_247'),
                'weekly_hours' => $weeklyHours,
                'closed_dates' => $closedDates,
                'base_rate_30min' => $validated['base_rate_30min'] ?? 800,
                'peak_rate_30min' => $validated['peak_rate_30min'] ?? 1200,
                'weekend_rate_30min' => $validated['weekend_rate_30min'] ?? 1000,
                'peak_start_hour' => $validated['peak_start_hour'] ?? 18,
                'peak_end_hour' => $validated['peak_end_hour'] ?? 22,
                'special_discount_percent' => $validated['special_discount_percent'] ?? 0,
                'special_offer_rule' => $validated['special_offer_rule'] ?? null,
                'advance_percent' => $validated['advance_percent'] ?? 50,
                'on_arrival_min_percent' => $minArrivalPct,
                'cancellation_hours' => $validated['cancellation_hours'] ?? 4,
                'max_advance_days' => $validated['max_advance_days'] ?? 30,
                'min_slots' => $minSlots,
                'slot_interval_minutes' => $slotInterval,
                'min_booking_minutes' => $minBookingMinutes,
                'hold_minutes' => (int) ($validated['hold_minutes'] ?? 10),
                'auto_confirm' => $request->boolean('auto_confirm', true),
                'booking_rules_text' => $validated['booking_rules_text'] ?? null,
                'cancellation_policy' => $validated['cancellation_policy'] ?? null,
                'online_payment_enabled' => $request->has('online_payment_enabled') ? $request->boolean('online_payment_enabled') : true,
                'offline_payment_enabled' => $request->has('offline_payment_enabled') ? $request->boolean('offline_payment_enabled') : true,
                'wizard_step' => (int) ($validated['wizard_step'] ?? ($isDraft ? 1 : 6)),
                'is_draft' => $isDraft,
                'status' => $status,
                'auto_approved' => $autoApproved,
                'rejection_reason' => $publishDecision['reason'] ?: null,
            ], $customizationAttributes);

            if (! $turf) {
                $attributes['slug'] = $this->generateUniqueSlug(Turf::class, $validated['name'], null, null, true);
                $turf = Turf::create($attributes);

                // Create default primary Ground automatically.
                Ground::create([
                    'owner_id' => $owner->id,
                    'turf_id' => $turf->id,
                    'name' => $turf->name . ' — Main Court',
                    'slug' => $this->generateUniqueSlug(Ground::class, 'main-court', $owner->id, null, true),
                    'sport_type' => $attributes['sports'][0] ?? 'Box Cricket',
                    'surface_type' => $turf->ground_type,
                    'capacity' => $turf->capacity,
                    'slot_rate_30min' => $turf->base_rate_30min,
                    'is_active' => true,
                ]);
            } else {
                $turf->update($attributes);
            }

            if ($selectedCategoryIds->isNotEmpty()) {
                $turf->categories()->sync($ownedCategories->pluck('id')->all());
            } elseif (! empty($sportsList)) {
                $matchedCategoryIds = $owner->categories()
                    ->whereIn('name', $sportsList)
                    ->pluck('id')
                    ->all();
                if (! empty($matchedCategoryIds)) {
                    $turf->categories()->sync($matchedCategoryIds);
                }
            }

            return $turf;
        });

        $message = $isDraft
            ? "Turf draft '{$turf->name}' saved! You can resume setup anytime."
            : ($turf->status === 'approved'
                ? "Turf '{$turf->name}' verified and auto-published live!"
                : ($publishDecision['reason']
                    ? "Turf '{$turf->name}' submitted for Admin review: {$publishDecision['reason']}"
                    : "Turf '{$turf->name}' submitted! Verify your mobile OTP in Business Profile to unlock instant auto-publish."));

        activity_log($isDraft ? 'turf.draft_saved' : 'turf.submitted', $message, $turf);

        return redirect()->route('owner.turfs.show', $turf)->with('success', $message);
    }

    protected function normalizeWeeklyHours(array $input, bool $open247): array
    {
        $defaults = Turf::defaultWeeklyHours();
        $normalized = [];

        foreach ($defaults as $day => $default) {
            if ($open247) {
                $normalized[$day] = ['open' => '00:00', 'close' => '24:00', 'is_closed' => false];
                continue;
            }

            $row = $input[$day] ?? [];
            $normalized[$day] = [
                'open' => Turf::normalizeClockTime($row['open'] ?? null, $default['open']),
                'close' => Turf::normalizeClockTime($row['close'] ?? null, $default['close']),
                'is_closed' => ! empty($row['is_closed']),
            ];
        }

        return $normalized;
    }
}
