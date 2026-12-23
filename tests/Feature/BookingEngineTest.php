<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Owner;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Turf;
use App\Models\TurfAddon;
use App\Models\TurfCategory;
use App\Models\TurfPricingRule;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Services\Booking\SlotAvailabilityService;
use Carbon\Carbon;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingEngineTest extends TestCase
{
    use RefreshDatabase;

    protected Owner $owner;

    protected User $ownerUser;

    protected User $customer;

    protected Turf $turf;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            SettingSeeder::class,
            PlanSeeder::class,
        ]);

        // Test on Growth Services plan (0% convenience fee) to verify booking features are never paywalled behind Pro
        $growthPlan = Plan::where('slug', 'growth-services')->firstOrFail();

        $this->ownerUser = User::create([
            'name' => 'Rajesh Owner',
            'email' => 'rajesh@yourturf.test',
            'phone' => '9876500001',
            'role' => 'owner',
            'is_active' => true,
            'password' => Hash::make('password'),
        ]);

        $this->owner = Owner::create([
            'user_id' => $this->ownerUser->id,
            'business_name' => 'Apex Box Arena',
            'slug' => 'apex-box-arena',
            'email' => 'rajesh@yourturf.test',
            'phone' => '9876500001',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'status' => 'active',
            'verification_fee_paid' => true,
        ]);

        Subscription::create([
            'owner_id' => $this->owner->id,
            'plan_id' => $growthPlan->id,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'amount_paid' => 999,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->customer = User::create([
            'name' => 'Aarav Player',
            'email' => 'aarav@yourturf.test',
            'phone' => '9876500002',
            'role' => 'customer',
            'is_active' => true,
            'password' => Hash::make('password'),
        ]);

        $this->turf = Turf::create([
            'owner_id' => $this->owner->id,
            'name' => 'Apex Cricket Turf',
            'slug' => 'apex-cricket-turf',
            'city' => 'Ahmedabad',
            'address' => 'SG Highway',
            'ground_type' => 'Artificial Grass',
            'capacity' => 22,
            'sports' => ['Cricket', 'Football'],
            'sport_rules' => ['Cricket' => 25, 'Football' => 14],
            'open_247' => false,
            'weekly_hours' => $this->buildWeeklyHours('08:00', '23:00'),
            'base_rate_30min' => 500,
            'peak_rate_30min' => 800,
            'weekend_rate_30min' => 700,
            'peak_start_hour' => 18,
            'peak_end_hour' => 22,
            'advance_percent' => 50,
            'cancellation_hours' => 4,
            'max_advance_days' => 30,
            'min_slots' => 1,
            'slot_interval_minutes' => 30,
            'min_booking_minutes' => 30,
            'hold_minutes' => 10,
            'auto_confirm' => true,
            'online_payment_enabled' => true,
            'offline_payment_enabled' => true,
            'status' => 'approved',
        ]);
    }

    protected function buildWeeklyHours(string $open, string $close): array
    {
        $hours = [];
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day) {
            $hours[$day] = ['open' => $open, 'close' => $close, 'is_closed' => false];
        }

        return $hours;
    }

    public function test_owner_booking_configuration_routes_work_without_pro_paywall(): void
    {
        $this->actingAs($this->ownerUser);

        $this->get(route('owner.categories.index'))->assertOk();
        $this->post(route('owner.categories.store'), [
            'name' => 'Box Cricket',
            'icon' => 'bi-trophy',
            'default_max_players' => 25,
            'is_active' => 1,
        ])->assertRedirect();

        $this->get(route('owner.addons.index'))->assertOk();
        $this->post(route('owner.addons.store'), [
            'turf_id' => $this->turf->id,
            'name' => 'Cricket Kit',
            'category' => 'equipment',
            'price' => 350,
            'pricing_type' => 'per_booking',
            'max_quantity' => 3,
            'is_available' => 1,
        ])->assertRedirect();

        $this->post(route('owner.turfs.pricing-rules.store', $this->turf), [
            'name' => 'Night Prime',
            'day_type' => 'all',
            'start_time' => '18:00',
            'end_time' => '23:00',
            'rate_30min' => 950,
            'priority' => 40,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('turf_categories', ['owner_id' => $this->owner->id, 'name' => 'Box Cricket', 'default_max_players' => 25]);
        $this->assertDatabaseHas('turf_addons', ['owner_id' => $this->owner->id, 'name' => 'Cricket Kit']);
        $this->assertDatabaseHas('turf_pricing_rules', ['turf_id' => $this->turf->id, 'name' => 'Night Prime']);
    }

    public function test_owner_configurable_slot_duration_changes_customer_slots_and_pricing(): void
    {
        $service = app(SlotAvailabilityService::class);
        $weekdayDate = Carbon::parse('next monday')->startOfDay();

        // 1. Owner configures 60-minute (1 hour) slots
        $this->turf->update(['slot_interval_minutes' => 60, 'min_booking_minutes' => 60]);
        $hourlyPayload = $service->getSlotsForDate($this->turf, $weekdayDate);

        $this->assertEquals('1 hour', $hourlyPayload['slot_duration_label']);
        $firstSlot = $hourlyPayload['slots'][0];
        $this->assertEquals('8:00 AM – 9:00 AM', $firstSlot['label']);
        $this->assertEquals(1000.0, $firstSlot['rate']); // 2 x ₹500 base 30-min rate

        // 2. Owner configures 120-minute (2 hours) slots
        $this->turf->update(['slot_interval_minutes' => 120, 'min_booking_minutes' => 120]);
        $twoHourPayload = $service->getSlotsForDate($this->turf, $weekdayDate);

        $this->assertEquals('2 hours', $twoHourPayload['slot_duration_label']);
        $firstTwoHour = $twoHourPayload['slots'][0];
        $secondTwoHour = $twoHourPayload['slots'][1];
        $this->assertEquals('8:00 AM – 10:00 AM', $firstTwoHour['label']);
        $this->assertEquals('10:00 AM – 12:00 PM', $secondTwoHour['label']);
        $this->assertEquals(2000.0, $firstTwoHour['rate']); // 4 x ₹500 base 30-min rate

        // Customer JSON availability endpoint reflects same 2-hour configured interval automatically
        $this->getJson(route('turfs.availability', ['turf' => $this->turf->slug, 'date' => $weekdayDate->toDateString()]))
            ->assertOk()
            ->assertJsonPath('slot_interval_minutes', 120)
            ->assertJsonPath('slots.0.label', '8:00 AM – 10:00 AM');
    }

    public function test_overnight_hours_and_custom_pricing_rules_calculate_accurately(): void
    {
        $this->turf->update([
            'weekly_hours' => $this->buildWeeklyHours('20:00', '02:00'),
            'slot_interval_minutes' => 60,
            'min_booking_minutes' => 60,
        ]);

        $date = Carbon::parse('next friday')->startOfDay();
        TurfPricingRule::create([
            'owner_id' => $this->owner->id,
            'turf_id' => $this->turf->id,
            'name' => 'Late Midnight Owl',
            'day_type' => 'all',
            'start_time' => '00:00',
            'end_time' => '03:00',
            'rate_30min' => 450,
            'priority' => 50,
            'is_active' => true,
        ]);

        $availability = app(SlotAvailabilityService::class)->getSlotsForDate($this->turf, $date);
        $this->assertTrue($availability['is_overnight']);
        $this->assertCount(6, $availability['slots']); // 20-21, 21-22, 22-23, 23-00, 00-01(+1d), 01-02(+1d)

        $overnightSlot = collect($availability['slots'])->firstWhere('start_time', '01:00');
        $this->assertNotNull($overnightSlot);
        $this->assertTrue($overnightSlot['is_next_day']);
        $this->assertEquals(900.0, $overnightSlot['rate']); // 2 x ₹450 Midnight rule
    }

    public function test_full_five_step_customer_booking_flow_with_addons_and_player_rule_cap(): void
    {
        $addonEquipment = TurfAddon::create([
            'owner_id' => $this->owner->id,
            'turf_id' => $this->turf->id,
            'name' => 'Cricket Bats & Balls',
            'category' => 'equipment',
            'price' => 300,
            'pricing_type' => 'per_booking',
            'max_quantity' => 2,
            'is_available' => true,
        ]);
        $addonLights = TurfAddon::create([
            'owner_id' => $this->owner->id,
            'turf_id' => null,
            'name' => 'Floodlights Boost',
            'category' => 'lighting',
            'price' => 100,
            'pricing_type' => 'per_slot',
            'max_quantity' => 1,
            'is_available' => true,
        ]);

        $date = Carbon::parse('next tuesday')->startOfDay();
        $slot1 = $date->copy()->setTime(10, 0)->format('Y-m-d H:i');
        $slot2 = $date->copy()->setTime(10, 30)->format('Y-m-d H:i');

        $this->actingAs($this->customer);

        // Step 1-2 view & Hold lock
        $this->get(route('turfs.book', $this->turf))->assertOk();
        $holdRes = $this->post(route('turfs.book.hold', $this->turf), [
            'booking_date' => $date->toDateString(),
            'sport_name' => 'Cricket',
            'slot_keys' => [$slot1, $slot2],
            'player_count' => 15,
        ]);

        $booking = Booking::firstOrFail();
        $holdRes->assertRedirect(route('customer.bookings.checkout.details', $booking));
        $this->assertEquals('held', $booking->status);
        $this->assertEquals(1000.0, (float) $booking->slots_subtotal);

        // Sport rule cap test: Cricket allows max 25 players (26 must fail!)
        $this->from(route('customer.bookings.checkout.details', $booking))
            ->post(route('customer.bookings.checkout.details.save', $booking), [
                'customer_name' => 'Aarav Player',
                'customer_phone' => '9876500002',
                'sport_name' => 'Cricket',
                'player_count' => 26,
            ])
            ->assertSessionHasErrors('player_count');

        // Step 3 valid submission with 25 players + add-ons
        $this->post(route('customer.bookings.checkout.details.save', $booking), [
            'customer_name' => 'Aarav Player',
            'customer_phone' => '9876500002',
            'customer_email' => 'aarav@yourturf.test',
            'sport_name' => 'Cricket',
            'player_count' => 25,
            'addons' => [
                $addonEquipment->id => 1, // ₹300 per booking
                $addonLights->id => 1,    // ₹100 * 2 slots = ₹200
            ],
        ])->assertRedirect(route('customer.bookings.checkout.payment', $booking));

        $booking->refresh();
        $this->assertEquals(500.0, (float) $booking->addons_total);
        $this->assertEquals(1500.0, (float) $booking->total_amount);

        // Step 4 -> Step 5 Payment confirmation (50% advance online)
        $this->post(route('customer.bookings.checkout.payment.complete', $booking), [
            'payment_option' => 'online_advance',
            'payment_method' => 'razorpay_upi',
        ])->assertRedirect(route('customer.bookings.confirmation', $booking));

        $booking->refresh();
        $this->assertEquals('confirmed', $booking->status);
        $this->assertEquals('partially_paid', $booking->payment_status);
        $this->assertEquals(750.0, (float) $booking->paid_amount);
        $this->assertEquals(750.0, (float) $booking->balance_amount);

        $this->get(route('customer.bookings.confirmation', $booking))
            ->assertOk()
            ->assertSee($booking->booking_reference)
            ->assertSee('Cricket Bats & Balls');
    }

    public function test_double_booking_prevented_and_expired_hold_releases_slots(): void
    {
        $bookingService = app(BookingService::class);
        $availability = app(SlotAvailabilityService::class);

        $customer2 = User::create([
            'name' => 'Karan Second',
            'email' => 'karan@yourturf.test',
            'phone' => '9876500099',
            'role' => 'customer',
            'is_active' => true,
            'password' => Hash::make('password'),
        ]);

        $date = Carbon::parse('next wednesday')->startOfDay();
        $slotKey = $date->copy()->setTime(16, 0)->format('Y-m-d H:i');

        // Customer 1 holds slot
        $hold = $bookingService->createHoldBooking($this->turf, $this->customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slotKey],
            'player_count' => 10,
        ]);

        // Customer 2 cannot book same held slot
        try {
            $bookingService->createHoldBooking($this->turf, $customer2, [
                'booking_date' => $date->toDateString(),
                'slot_keys' => [$slotKey],
                'player_count' => 10,
            ]);
            $this->fail('Expected ValidationException due to slot already held.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('slot_keys', $e->errors());
        }

        // Simulate 10-minute checkout hold timeout expiration
        $hold->update(['hold_expires_at' => now()->subMinute()]);
        $released = $availability->releaseExpiredHolds($this->turf->id);
        $this->assertEquals(1, $released);
        $this->assertEquals('expired', $hold->fresh()->status);

        // Customer 2 can now acquire the exact same slot cleanly!
        $secondHold = $bookingService->createHoldBooking($this->turf, $customer2, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slotKey],
            'player_count' => 10,
        ]);
        $this->assertEquals('held', $secondHold->status);
    }

    public function test_owner_slot_block_and_manual_booking_update_customer_availability_and_enforce_isolation(): void
    {
        $date = Carbon::parse('next thursday')->startOfDay();
        $this->actingAs($this->ownerUser);

        // Owner blocks 14:00 - 15:00
        $this->post(route('owner.blocks.store'), [
            'turf_id' => $this->turf->id,
            'block_date' => $date->toDateString(),
            'start_time' => '14:00',
            'end_time' => '15:00',
            'reason' => 'Turf Washing',
        ])->assertRedirect();

        // Owner creates manual walk-in booking at 15:00 - 15:30
        $walkinSlot = $date->copy()->setTime(15, 0)->format('Y-m-d H:i');
        $this->post(route('owner.bookings.store'), [
            'turf_id' => $this->turf->id,
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$walkinSlot],
            'customer_name' => 'Walk-in Squad',
            'customer_phone' => '9876511111',
            'player_count' => 10,
            'manual_payment_status' => 'partial_offline',
            'manual_payment_method' => 'offline_cash',
        ])->assertRedirect();

        $walkinBooking = Booking::latest('id')->firstOrFail();

        // Verify Owner calendar, bookings index, and reports render cleanly
        $this->get(route('owner.bookings.index'))->assertOk()->assertSee($walkinBooking->booking_reference);
        $this->get(route('owner.bookings.calendar', ['view' => 'month', 'date' => $date->toDateString()]))->assertOk();
        $this->get(route('owner.bookings.reports'))->assertOk();

        // Owner collects remaining offline balance
        $this->post(route('owner.bookings.payment', $walkinBooking), [
            'amount' => 250,
            'method' => 'offline_upi',
        ])->assertRedirect();
        $this->assertEquals('paid', $walkinBooking->fresh()->payment_status);

        // Customer availability API shows 14:00 as blocked and 15:00 as booked
        $payload = app(SlotAvailabilityService::class)->getSlotsForDate($this->turf, $date);
        $blockedSlot = collect($payload['slots'])->firstWhere('start_time', '14:00');
        $bookedSlot = collect($payload['slots'])->firstWhere('start_time', '15:00');
        $this->assertEquals('blocked', $blockedSlot['status']);
        $this->assertEquals('booked', $bookedSlot['status']);

        // Customer isolation check: another customer receives 403 trying to view another booking
        $strangerCustomer = User::create([
            'name' => 'Stranger',
            'email' => 'stranger@yourturf.test',
            'phone' => '9999999999',
            'role' => 'customer',
            'is_active' => true,
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($strangerCustomer);
        $this->get(route('customer.bookings.show', $walkinBooking))->assertForbidden();
    }
}
