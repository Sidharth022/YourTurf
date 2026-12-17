<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CommunicationTemplate;
use App\Models\Coupon;
use App\Models\CustomForm;
use App\Models\Ground;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\Service;
use App\Models\StaffMember;
use App\Models\Subscription;
use App\Models\Turf;
use App\Models\TurfAddon;
use App\Models\TurfCategory;
use App\Models\TurfPricingRule;
use App\Models\TurfSlotBlock;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AllModulesVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $growthOwner;
    private User $proOwner;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@turfsaas.test')->firstOrFail();
        $this->growthOwner = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $this->proOwner = User::where('email', 'pro@turfsaas.test')->firstOrFail();
        $this->customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
    }

    public function test_public_discovery_filters_sorting_and_profile_endpoints_work(): void
    {
        // Public listings with all query filters & sorting options
        foreach (['recommended', 'price_low', 'price_high', 'rating'] as $sort) {
            $this->get(route('turfs.index', [
                'q' => 'GreenField',
                'city' => 'Ahmedabad',
                'ground_type' => 'Artificial Grass',
                'sport' => 'Box Cricket',
                'max_price' => '2000',
                'sort' => $sort,
            ]))->assertOk();
        }

        // Approved turf detail page & guest availability
        $approvedTurf = Turf::where('status', 'approved')->firstOrFail();
        $this->get(route('turfs.show', $approvedTurf))->assertOk()->assertSee($approvedTurf->name);
        $this->get(route('turfs.book', $approvedTurf))->assertOk();
        $this->getJson(route('turfs.availability', ['turf' => $approvedTurf->slug, 'date' => now()->addDay()->toDateString()]))
            ->assertOk()
            ->assertJsonStructure(['is_open', 'slots']);

        // Guest hitting hold endpoint redirects to login; authenticated customer holdRedirect goes to step1
        $this->post(route('turfs.book.hold', $approvedTurf))->assertRedirect(route('login'));
        $this->actingAs($this->customer)->get(route('turfs.book.hold.redirect', $approvedTurf))
            ->assertRedirect(route('turfs.book', $approvedTurf));

        // Shared Profile update
        $this->actingAs($this->admin)->get(route('profile.edit'))->assertOk();
        $this->actingAs($this->admin)->put(route('profile.update'), [
            'name' => 'Platform Super Admin',
            'email' => $this->admin->email,
            'phone' => '9000000099',
        ])->assertRedirect();
        $this->assertSame('Platform Super Admin', $this->admin->fresh()->name);

        // Logout works cleanly
        $this->actingAs($this->admin)->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        // Deactivated user blocked by RoleMiddleware & AuthController login
        $this->customer->update(['is_active' => false]);
        $this->actingAs($this->customer)->get(route('customer.dashboard'))->assertRedirect(route('login'));
        $this->post('/login', ['email' => $this->customer->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
    }

    public function test_admin_remaining_crud_filters_and_lifecycle_actions_work(): void
    {
        $this->actingAs($this->admin);

        // Users filtering & update
        $this->get(route('admin.users.index', ['search' => 'Vikram', 'role' => 'owner', 'status' => 'active']))->assertOk();
        $this->put(route('admin.users.update', $this->customer), [
            'name' => 'Priya Mehta Edit',
            'email' => $this->customer->email,
            'phone' => '9000000003',
            'role' => 'customer',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.show', $this->customer));
        $this->assertSame('Priya Mehta Edit', $this->customer->fresh()->name);

        // Plan toggle & delete unused plan (cannot delete active plan)
        $starter = Plan::where('slug', 'starter-base')->firstOrFail();
        $this->patch(route('admin.plans.toggle', $starter))->assertRedirect();
        $this->assertFalse($starter->fresh()->is_active);
        $this->patch(route('admin.plans.toggle', $starter))->assertRedirect();

        $unusedPlan = Plan::create([
            'name' => 'Temp Plan',
            'slug' => 'temp-plan',
            'base_registration_price' => 200,
            'services_addon_price' => 0,
            'analytics_leads_addon_price' => 0,
            'monthly_price' => 250,
            'yearly_price' => 2500,
            'trial_days' => 7,
            'max_turfs' => 1,
            'max_grounds' => 1,
            'max_staff' => 1,
            'max_services' => 1,
            'is_active' => true,
        ]);
        $this->delete(route('admin.plans.destroy', $unusedPlan))->assertRedirect(route('admin.plans.index'));
        $this->assertSoftDeleted('plans', ['id' => $unusedPlan->id]);

        // Subscription filtering & cancel
        $sub = Subscription::firstOrFail();
        $this->get(route('admin.subscriptions.index', ['search' => 'GreenField', 'status' => 'active']))->assertOk();
        $this->patch(route('admin.subscriptions.cancel', $sub))->assertRedirect();
        $this->assertSame('cancelled', $sub->fresh()->status);

        // Transactions & Activity logs filtering
        $this->get(route('admin.transactions.index', ['search' => 'INV-', 'status' => 'paid']))->assertOk();
        $this->get(route('admin.activity-logs.index', ['search' => 'admin']))->assertOk();

        // Admin Turfs & Approvals workflow (approve pending Bopal turf, reject, toggle)
        $pendingTurf = Turf::where('status', 'pending')->firstOrFail();
        $this->get(route('admin.turfs.index'))->assertOk()->assertSee($pendingTurf->name);
        $this->get(route('admin.turfs.show', $pendingTurf))->assertOk();
        $this->patch(route('admin.turfs.approve', $pendingTurf))->assertRedirect();
        $this->assertSame('approved', $pendingTurf->fresh()->status);
        $this->patch(route('admin.turfs.reject', $pendingTurf), ['rejection_reason' => 'Missing floodlight proof'])->assertRedirect();
        $this->assertSame('rejected', $pendingTurf->fresh()->status);
        $this->assertSame('Missing floodlight proof', $pendingTurf->fresh()->rejection_reason);
        $this->patch(route('admin.turfs.toggle-status', $pendingTurf))->assertRedirect();
        $this->assertSame('approved', $pendingTurf->fresh()->status);
    }

    public function test_owner_turf_ground_category_addon_block_booking_service_staff_coupon_lead_and_comm_crud_all_work(): void
    {
        $owner = $this->proOwner->owner;
        $turf = $owner->turfs()->firstOrFail();
        $this->actingAs($this->proOwner);

        // Turfs index filters, show, wizard edit, toggle status
        $this->get(route('owner.turfs.index', ['search' => 'Apex', 'status' => 'approved']))->assertOk();
        $this->get(route('owner.turfs.show', $turf))->assertOk();
        $this->get(route('owner.turfs.wizard.edit', $turf))->assertOk();
        $this->patch(route('owner.turfs.toggle-status', $turf))->assertRedirect();
        $this->assertSame('inactive', $turf->fresh()->status);
        $this->patch(route('owner.turfs.toggle-status', $turf))->assertRedirect();
        $this->assertSame('approved', $turf->fresh()->status);

        // Ground update & destroy
        $this->post(route('owner.turfs.grounds.store', $turf), [
            'name' => 'Temp Ground',
            'sport_type' => 'Football 5v5',
            'surface_type' => 'Artificial Grass',
            'capacity' => 12,
            'slot_rate_30min' => 700,
            'is_active' => '1',
        ])->assertRedirect();
        $ground = Ground::where('name', 'Temp Ground')->firstOrFail();
        $this->put(route('owner.turfs.grounds.update', [$turf, $ground]), [
            'name' => 'Temp Ground Updated',
            'sport_type' => 'Football 7v7',
            'surface_type' => 'Hybrid Turf',
            'capacity' => 14,
            'slot_rate_30min' => 850,
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('Temp Ground Updated', $ground->fresh()->name);
        $this->delete(route('owner.turfs.grounds.destroy', [$turf, $ground]))->assertRedirect();

        // Pricing rule create & delete
        $this->post(route('owner.turfs.pricing-rules.store', $turf), [
            'name' => 'Early Bird',
            'day_type' => 'weekday',
            'start_time' => '06:00',
            'end_time' => '09:00',
            'rate_30min' => 550,
            'priority' => 20,
            'is_active' => '1',
        ])->assertRedirect();
        $rule = TurfPricingRule::where('turf_id', $turf->id)->where('name', 'Early Bird')->firstOrFail();
        $this->delete(route('owner.turfs.pricing-rules.destroy', [$turf, $rule]))->assertRedirect();

        // Categories CRUD
        $this->post(route('owner.categories.store'), [
            'name' => 'Padel Tennis',
            'icon' => 'bi-dribbble',
            'default_max_players' => 4,
            'is_active' => '1',
        ])->assertRedirect();
        $cat = TurfCategory::where('owner_id', $owner->id)->where('name', 'Padel Tennis')->firstOrFail();
        $this->put(route('owner.categories.update', $cat), [
            'name' => 'Padel Doubles',
            'icon' => 'bi-dribbble',
            'default_max_players' => 4,
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('Padel Doubles', $cat->fresh()->name);
        $this->delete(route('owner.categories.destroy', $cat))->assertRedirect();

        // Addons CRUD + toggle
        $this->post(route('owner.addons.store'), [
            'turf_id' => $turf->id,
            'name' => 'Energy Drinks Pack',
            'category' => 'hospitality',
            'price' => 250,
            'pricing_type' => 'per_booking',
            'max_quantity' => 5,
            'is_available' => '1',
        ])->assertRedirect();
        $addon = TurfAddon::where('owner_id', $owner->id)->where('name', 'Energy Drinks Pack')->firstOrFail();
        $this->post(route('owner.addons.toggle', $addon))->assertRedirect();
        $this->assertFalse($addon->fresh()->is_available);
        $this->put(route('owner.addons.update', $addon), [
            'turf_id' => $turf->id,
            'name' => 'Hydration Pack',
            'category' => 'hospitality',
            'price' => 300,
            'pricing_type' => 'per_booking',
            'max_quantity' => 5,
            'is_available' => '1',
        ])->assertRedirect();
        $this->delete(route('owner.addons.destroy', $addon))->assertRedirect();

        // Slot blocks index, store & destroy
        $this->get(route('owner.blocks.index'))->assertOk();
        $this->post(route('owner.blocks.store'), [
            'turf_id' => $turf->id,
            'block_date' => now()->addDays(5)->toDateString(),
            'is_full_day' => '1',
            'reason' => 'Corporate Tournament',
        ])->assertRedirect();
        $block = TurfSlotBlock::where('owner_id', $owner->id)->latest('id')->firstOrFail();
        $this->delete(route('owner.blocks.destroy', $block))->assertRedirect();

        // Owner bookings create, live slots JSON, calendar day/week/month, show, status, reports CSV, cancel
        $this->get(route('owner.bookings.create'))->assertOk();
        $this->getJson(route('owner.bookings.slots', ['turf_id' => $turf->id, 'date' => now()->addDays(2)->toDateString()]))
            ->assertOk()
            ->assertJsonStructure(['is_open', 'slots']);
        $this->get(route('owner.bookings.calendar', ['view' => 'day']))->assertOk();
        $this->get(route('owner.bookings.calendar', ['view' => 'week']))->assertOk();
        $this->get(route('owner.bookings.calendar', ['view' => 'month']))->assertOk();
        $this->get(route('owner.bookings.reports', ['export' => 'csv']))->assertOk()->assertHeader('content-type', 'text/csv; charset=utf-8');

        $walkinDate = Carbon::parse('next friday')->startOfDay();
        $this->post(route('owner.bookings.store'), [
            'turf_id' => $turf->id,
            'booking_date' => $walkinDate->toDateString(),
            'slot_keys' => [$walkinDate->copy()->setTime(14, 0)->format('Y-m-d H:i')],
            'customer_name' => 'Pro Walk-in Squad',
            'customer_phone' => '9820012345',
            'player_count' => 10,
            'manual_payment_status' => 'unpaid',
            'manual_payment_method' => 'offline_cash',
        ])->assertRedirect();

        $booking = $owner->bookings()->latest('id')->firstOrFail();
        $this->get(route('owner.bookings.show', $booking))->assertOk();
        $this->post(route('owner.bookings.status', $booking), ['status' => 'confirmed'])->assertRedirect();
        $this->post(route('owner.bookings.status', $booking), ['status' => 'completed'])->assertRedirect();
        $this->assertSame('completed', $booking->fresh()->status);

        // Completed bookings cannot be cancelled retroactively
        $this->post(route('owner.bookings.cancel', $booking), ['reason' => 'Rainout'])->assertRedirect();
        $this->assertSame('completed', $booking->fresh()->status);

        // Active walk-in bookings can still be cancelled cleanly
        $this->post(route('owner.bookings.store'), [
            'turf_id' => $turf->id,
            'booking_date' => $walkinDate->toDateString(),
            'slot_keys' => [$walkinDate->copy()->setTime(15, 0)->format('Y-m-d H:i')],
            'customer_name' => 'Pro Walk-in Squad Two',
            'customer_phone' => '9820012346',
            'player_count' => 10,
            'manual_payment_status' => 'unpaid',
            'manual_payment_method' => 'offline_cash',
        ])->assertRedirect();
        $cancelableBooking = $owner->bookings()->latest('id')->firstOrFail();
        $this->post(route('owner.bookings.cancel', $cancelableBooking), ['reason' => 'Rainout'])->assertRedirect();
        $this->assertSame('cancelled', $cancelableBooking->fresh()->status);

        // Services update & destroy
        $service = $owner->services()->firstOrFail();
        $this->put(route('owner.services.update', $service), [
            'turf_id' => $turf->id,
            'title' => 'Updated League Slot',
            'duration_minutes' => 90,
            'price' => 4500,
            'status' => 'published',
        ])->assertRedirect(route('owner.services.index'));
        $this->delete(route('owner.services.destroy', $service))->assertRedirect(route('owner.services.index'));

        // Form builder create & destroy
        $this->post(route('owner.forms.store'), [
            'turf_id' => $turf->id,
            'name' => 'Quick Tournament Form',
            'fields_json' => json_encode([['id' => 'f1', 'type' => 'text', 'label' => 'Captain Name', 'required' => true, 'options' => []]]),
            'is_active' => '1',
        ])->assertRedirect();
        $createdForm = CustomForm::where('owner_id', $owner->id)->where('name', 'Quick Tournament Form')->firstOrFail();
        $this->delete(route('owner.forms.destroy', $createdForm))->assertRedirect(route('owner.forms.index'));

        // Staff update, toggle & delete
        $this->post(route('owner.staff.store'), [
            'name' => 'Ajay Guard',
            'role_title' => 'Gate Manager',
            'phone' => '9811199888',
            'shift_label' => 'Night',
            'is_active' => '1',
        ])->assertRedirect();
        $staff = StaffMember::where('owner_id', $owner->id)->where('name', 'Ajay Guard')->firstOrFail();
        $this->patch(route('owner.staff.toggle', $staff))->assertRedirect();
        $this->put(route('owner.staff.update', $staff), [
            'name' => 'Ajay Senior',
            'role_title' => 'Night Supervisor',
            'phone' => '9811199888',
            'shift_label' => 'Night',
            'is_active' => '1',
        ])->assertRedirect();
        $this->delete(route('owner.staff.destroy', $staff))->assertRedirect();

        // Coupons update, toggle & delete
        $this->post(route('owner.coupons.store'), [
            'code' => 'NIGHT50',
            'title' => 'Night Discount',
            'discount_type' => 'flat',
            'discount_value' => 50,
            'min_order_amount' => 500,
            'is_active' => '1',
        ])->assertRedirect();
        $coupon = Coupon::where('owner_id', $owner->id)->where('code', 'NIGHT50')->firstOrFail();
        $this->patch(route('owner.coupons.toggle', $coupon))->assertRedirect();
        $this->put(route('owner.coupons.update', $coupon), [
            'code' => 'NIGHT50',
            'title' => 'Night Discount Revised',
            'discount_type' => 'flat',
            'discount_value' => 100,
            'min_order_amount' => 500,
            'is_active' => '1',
        ])->assertRedirect();
        $this->delete(route('owner.coupons.destroy', $coupon))->assertRedirect();

        // Leads update & delete
        $lead = $owner->leads()->firstOrFail();
        $this->put(route('owner.leads.update', $lead), [
            'turf_id' => $turf->id,
            'name' => $lead->name . ' Updated',
            'phone' => $lead->phone,
            'sport_interest' => 'Box Cricket',
            'source' => 'Website',
            'stage' => 'contacted',
            'estimated_value' => 30000,
        ])->assertRedirect();
        $this->delete(route('owner.leads.destroy', $lead))->assertRedirect();

        // Communications index, template update & whatsapp config update
        $this->get(route('owner.communications.index'))->assertOk();
        $tpl = CommunicationTemplate::where('owner_id', $owner->id)->firstOrFail();
        $this->put(route('owner.communications.templates.update', $tpl), [
            'subject' => 'Updated Subject',
            'body' => 'Updated message body for {{customer_name}}',
            'is_active' => '1',
        ])->assertRedirect();
        $this->put(route('owner.communications.whatsapp'), [
            'whatsapp_phone_number_id' => '104928172635499',
            'whatsapp_waba_id' => '229384756102999',
            'whatsapp_verify_token' => 'verify_token_123',
            'whatsapp_enabled' => '1',
        ])->assertRedirect();
    }

    public function test_customer_bookings_tabs_coupon_offline_checkout_and_cancellation_cutoff_work(): void
    {
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $this->actingAs($this->customer);

        // Customer bookings tabs
        foreach (['all', 'upcoming', 'completed', 'cancelled', 'held'] as $tab) {
            $this->get(route('customer.bookings.index', ['tab' => $tab]))->assertOk();
        }

        // Book 1-hour slots on greenfield-sindhu-bhavan (configured with 60-min interval) using TURF10 coupon + offline pay
        $date = Carbon::parse('next monday')->startOfDay();
        $slot1 = $date->copy()->setTime(10, 0)->format('Y-m-d H:i');
        $slot2 = $date->copy()->setTime(11, 0)->format('Y-m-d H:i');

        $holdRes = $this->post(route('turfs.book.hold', $turf), [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slot1, $slot2],
            'player_count' => 10,
        ]);

        $booking = Booking::where('user_id', $this->customer->id)->latest('id')->firstOrFail();
        $holdRes->assertRedirect(route('customer.bookings.checkout.details', $booking));

        // Step 3 with TURF10 coupon (₹3200 -> 10% off = ₹320 discount -> ₹2880 total)
        $this->post(route('customer.bookings.checkout.details.save', $booking), [
            'customer_name' => $this->customer->name,
            'customer_phone' => '9000000003',
            'player_count' => 10,
            'coupon_code' => 'TURF10',
        ])->assertRedirect(route('customer.bookings.checkout.payment', $booking));

        $this->assertEquals(320.0, (float) $booking->fresh()->discount_amount);
        $this->assertEquals(2880.0, (float) $booking->fresh()->total_amount);

        // Step 4 offline pay at turf when owner configures 0% upfront on-arrival minimum
        $turf->update(['on_arrival_min_percent' => 0]);

        $this->post(route('customer.bookings.checkout.payment.complete', $booking), [
            'payment_option' => 'offline_turf',
            'payment_method' => 'offline_cash',
        ])->assertRedirect(route('customer.bookings.confirmation', $booking));

        $this->assertSame('pending', $booking->fresh()->status);
        $this->get(route('customer.bookings.show', $booking))->assertOk()->assertSee($booking->booking_reference);

        // Customer cancels booking cleanly
        $this->post(route('customer.bookings.cancel', $booking), ['reason' => 'Plan changed'])
            ->assertRedirect(route('customer.bookings.show', $booking));
        $this->assertSame('cancelled', $booking->fresh()->status);

        // Cutoff window enforcement on confirmed booking starting in 1 hour (cutoff is 4 hours)
        $soonBooking = Booking::create([
            'booking_reference' => 'YT-CUTOFF-001',
            'owner_id' => $turf->owner_id,
            'turf_id' => $turf->id,
            'user_id' => $this->customer->id,
            'sport_name' => 'Box Cricket',
            'booking_date' => now()->toDateString(),
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
            'slot_count' => 2,
            'duration_minutes' => 60,
            'customer_name' => $this->customer->name,
            'customer_phone' => '9000000003',
            'total_amount' => 1000,
            'balance_amount' => 0,
            'paid_amount' => 1000,
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        $this->post(route('customer.bookings.cancel', $soonBooking))
            ->assertSessionHas('error');
        $this->assertSame('confirmed', $soonBooking->fresh()->status);
    }
}
