<?php

namespace Database\Seeders;

use App\Models\Owner;
use App\Models\TurfAddon;
use App\Models\TurfCategory;
use App\Models\TurfPricingRule;
use App\Models\TurfSlotBlock;
use App\Models\User;
use App\Services\Booking\BookingService;
use Illuminate\Database\Seeder;

class BookingDemoSeeder extends Seeder
{
    public function run(): void
    {
        $owner = Owner::where('slug', 'greenfield-sports-arena')->first() ?? Owner::first();
        if (! $owner) {
            return;
        }

        $categories = TurfCategory::ensureDefaultsForOwner($owner);
        $cricketCat = $categories->firstWhere('slug', 'box-cricket') ?? $categories->first();
        $footballCat = $categories->firstWhere('slug', 'football-5v5') ?? $categories->skip(1)->first();

        $turfs = $owner->turfs()->orderBy('id')->get();
        if ($turfs->isEmpty()) {
            return;
        }

        foreach ($turfs as $index => $turf) {
            // Configure realistic slot durations (1st turf: 1 hour, 2nd turf: 30 minutes)
            $interval = $index === 0 ? 60 : 30;
            $turf->update([
                'slot_interval_minutes' => $interval,
                'min_slots' => 1,
                'min_booking_minutes' => $interval,
                'hold_minutes' => 10,
                'sport_rules' => [
                    'Box Cricket' => ['max_players' => 25],
                    'Cricket' => ['max_players' => 25],
                    'Football 5v5' => ['max_players' => 14],
                    'Football 7v7' => ['max_players' => 18],
                ],
                'booking_rules_text' => 'Non-marking turf studs only. Please arrive 10 minutes before kickoff for check-in.',
                'cancellation_policy' => 'Free cancellation up to 4 hours before slot start time.',
                'online_payment_enabled' => true,
                'offline_payment_enabled' => true,
            ]);

            if ($cricketCat && $footballCat) {
                $turf->categories()->syncWithoutDetaching([$cricketCat->id, $footballCat->id]);
            }

            if (! $turf->pricingRules()->exists()) {
                TurfPricingRule::create([
                    'owner_id' => $owner->id,
                    'turf_id' => $turf->id,
                    'name' => 'Early Morning Saver',
                    'day_type' => 'weekday',
                    'start_time' => '06:00',
                    'end_time' => '10:00',
                    'rate_30min' => max(350, (float) $turf->base_rate_30min - 150),
                    'priority' => 20,
                    'is_active' => true,
                ]);

                TurfPricingRule::create([
                    'owner_id' => $owner->id,
                    'turf_id' => $turf->id,
                    'name' => 'Prime Floodlight Hours',
                    'day_type' => 'all',
                    'start_time' => '18:00',
                    'end_time' => '23:00',
                    'rate_30min' => (float) ($turf->peak_rate_30min ?: 1200),
                    'priority' => 30,
                    'is_active' => true,
                ]);
            }
        }

        // Paid Add-ons catalog
        $addonsSeed = [
            ['name' => 'Cricket Kit (2 Bats + Stumps + Tennis Balls)', 'category' => 'equipment', 'price' => 300, 'pricing_type' => 'per_booking', 'max_quantity' => 3, 'description' => 'Complete box cricket kit for the entire match session.'],
            ['name' => 'Official Match Football + Bibs', 'category' => 'equipment', 'price' => 150, 'pricing_type' => 'per_booking', 'max_quantity' => 3, 'description' => 'FIFA-grade match ball with 14 team training bibs.'],
            ['name' => 'High-Lux Stadium Floodlights', 'category' => 'lighting', 'price' => 200, 'pricing_type' => 'per_slot', 'max_quantity' => 1, 'description' => 'Full overhead stadium LED array for night visibility.'],
            ['name' => 'Chilled Water & Electrolyte Crate', 'category' => 'hospitality', 'price' => 25, 'pricing_type' => 'per_player', 'max_quantity' => 2, 'description' => 'Mineral water bottles and sports hydration per player.'],
        ];

        $firstAddon = null;
        foreach ($addonsSeed as $idx => $aRow) {
            $addon = TurfAddon::firstOrCreate(
                ['owner_id' => $owner->id, 'name' => $aRow['name']],
                array_merge($aRow, [
                    'owner_id' => $owner->id,
                    'turf_id' => null,
                    'is_available' => true,
                    'sort_order' => $idx + 1,
                ])
            );
            $firstAddon ??= $addon;
        }

        $primaryTurf = $turfs->first();
        $tomorrow = now()->addDay()->startOfDay();

        if (! TurfSlotBlock::where('turf_id', $primaryTurf->id)->where('block_date', $tomorrow->toDateString())->exists()) {
            TurfSlotBlock::create([
                'owner_id' => $owner->id,
                'turf_id' => $primaryTurf->id,
                'block_date' => $tomorrow->toDateString(),
                'is_full_day' => false,
                'starts_at' => $tomorrow->copy()->setTime(7, 0),
                'ends_at' => $tomorrow->copy()->setTime(8, 0),
                'reason' => 'Scheduled Pitch Rolling & Net Inspection',
                'created_by' => $owner->user_id,
            ]);
        }

        // Create realistic online & walk-in sample bookings if none exist yet
        if (! $owner->bookings()->exists()) {
            /** @var BookingService $bookingService */
            $bookingService = app(BookingService::class);
            $customer = User::where('role', 'customer')->first();

            if ($customer) {
                $slotDate = now()->addDays(2)->startOfDay();
                $slotKey1 = $slotDate->copy()->setTime(18, 0)->format('Y-m-d H:i');
                $slotKey2 = $slotDate->copy()->setTime(19, 0)->format('Y-m-d H:i');

                $b1 = $bookingService->createHoldBooking($primaryTurf, $customer, [
                    'booking_date' => $slotDate->toDateString(),
                    'turf_category_id' => $cricketCat?->id,
                    'sport_name' => $cricketCat?->name ?? 'Box Cricket',
                    'slot_keys' => [$slotKey1, $slotKey2],
                    'player_count' => 14,
                ]);

                $b1 = $bookingService->updateAddonsAndDetails($b1, [
                    'customer_name' => $customer->name,
                    'customer_phone' => $customer->phone ?: '9876543210',
                    'customer_email' => $customer->email,
                    'player_count' => 14,
                    'addons' => $firstAddon ? [$firstAddon->id => 1] : [],
                ], false);

                $bookingService->finalizeBookingPayment($b1, 'online_full', 'razorpay_upi');
            }

            $walkinDate = now()->addDay()->startOfDay();
            $bookingService->createManualBooking($owner, [
                'turf_id' => $primaryTurf->id,
                'booking_date' => $walkinDate->toDateString(),
                'turf_category_id' => $footballCat?->id,
                'sport_name' => $footballCat?->name ?? 'Football 5v5',
                'slot_keys' => [$walkinDate->copy()->setTime(20, 0)->format('Y-m-d H:i')],
                'customer_name' => 'Rohan Deshmukh (Corporate League)',
                'customer_phone' => '9898123456',
                'player_count' => 12,
                'manual_payment_status' => 'partial_offline',
                'manual_payment_method' => 'offline_cash',
                'notes' => 'Weekly 5v5 corporate friendly match',
            ]);
        }
    }
}
