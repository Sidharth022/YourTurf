<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\CustomForm;
use App\Models\FormSubmission;
use App\Models\Ground;
use App\Models\Lead;
use App\Models\Owner;
use App\Models\Plan;
use App\Models\Service;
use App\Models\StaffMember;
use App\Models\SubscriptionPayment;
use App\Models\Turf;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $growthUser;
    private User $proUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->growthUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $this->proUser = User::where('email', 'pro@turfsaas.test')->firstOrFail();
    }

    public function test_owner_portal_pages_render_according_to_plan_tier(): void
    {
        // Growth Services (₹300) sees Turfs, Services, Forms, Staff, Coupons, Communications, Subscription, Profile
        $this->actingAs($this->growthUser)->get(route('owner.dashboard'))->assertStatus(200)->assertSee('GreenField Sports Arena');
        $this->actingAs($this->growthUser)->get(route('owner.subscription.index'))->assertStatus(200)->assertSee('Growth Services');
        $this->actingAs($this->growthUser)->get(route('owner.turfs.index'))->assertStatus(200);
        $this->actingAs($this->growthUser)->get(route('owner.services.index'))->assertStatus(200);
        $this->actingAs($this->growthUser)->get(route('owner.forms.index'))->assertStatus(200);
        $this->actingAs($this->growthUser)->get(route('owner.forms.submissions'))->assertStatus(200);
        $this->actingAs($this->growthUser)->get(route('owner.staff.index'))->assertStatus(200);
        $this->actingAs($this->growthUser)->get(route('owner.coupons.index'))->assertStatus(200);
        $this->actingAs($this->growthUser)->get(route('owner.communications.index'))->assertStatus(200);
        $this->actingAs($this->growthUser)->get(route('owner.profile.edit'))->assertStatus(200);

        // Growth plan (₹300) redirects Pro-only modules (Leads & Analytics ₹600) to Subscription Upgrade
        $this->actingAs($this->growthUser)->get(route('owner.leads.index'))->assertRedirect(route('owner.subscription.index'));
        $this->actingAs($this->growthUser)->get(route('owner.analytics.index'))->assertRedirect(route('owner.subscription.index'));

        // Pro Scale (₹600) can open Leads CRM and Analytics directly
        $this->actingAs($this->proUser)->get(route('owner.leads.index'))->assertStatus(200)->assertSee('TCS Mumbai Strikers');
        $this->actingAs($this->proUser)->get(route('owner.analytics.index'))->assertStatus(200)->assertSee('Owner Analytics');
        $this->actingAs($this->proUser)->get(route('owner.analytics.export'))->assertStatus(200)->assertHeader('content-type', 'text/csv; charset=utf-8');
    }

    public function test_growth_owner_can_upgrade_to_pro_scale_and_view_receipt(): void
    {
        $proPlan = Plan::where('slug', 'pro-scale')->firstOrFail();

        $response = $this->actingAs($this->growthUser)->post(route('owner.subscription.checkout'), [
            'plan_id' => $proPlan->id,
            'billing_cycle' => 'monthly',
            'payment_method' => 'razorpay_upi',
        ]);

        $response->assertRedirect(route('owner.subscription.index'));
        $owner = $this->growthUser->owner->fresh();

        $this->assertTrue(plan_allows('leads_enabled', $owner));
        $this->assertTrue(plan_allows('analytics_enabled', $owner));
        $this->assertTrue(plan_allows('whatsapp_enabled', $owner));

        $payment = SubscriptionPayment::where('owner_id', $owner->id)->latest('id')->firstOrFail();
        $this->assertSame(1999.0, (float) $payment->total_amount);

        $this->actingAs($this->growthUser)->get(route('owner.subscription.receipt', $payment))->assertStatus(200)->assertSee($payment->invoice_number);
        $this->actingAs($this->growthUser)->get(route('owner.leads.index'))->assertStatus(200);
    }

    public function test_owner_wizard_saves_draft_submits_turf_and_enforces_turf_and_ground_quotas(): void
    {
        // Growth owner already has 2 seeded turfs (limit 2): creating a 3rd redirects to upgrade
        $this->actingAs($this->growthUser)->get(route('owner.turfs.wizard.create'))->assertRedirect(route('owner.subscription.index'));

        // Pro owner has Unlimited turfs & grounds
        $wizardRes = $this->actingAs($this->proUser)->post(route('owner.turfs.wizard.save'), [
            'save_action' => 'draft',
            'wizard_step' => 3,
            'business_name' => 'Apex 7v7 Sports Hub',
            'name' => 'Bandra RoofTop Arena',
            'ground_type' => 'Hybrid Turf',
            'capacity' => 14,
            'city' => 'Mumbai',
            'address' => 'Pali Hill Rooftop, Bandra West',
            'sports' => ['Box Cricket'],
            'amenities' => ['Floodlights', 'Parking'],
            'open_247' => '1',
            'closed_dates_json' => json_encode([['date' => '2026-12-31', 'reason' => 'NYE Private Event']]),
            'base_rate_30min' => 950,
            'peak_rate_30min' => 1350,
            'weekend_rate_30min' => 1150,
            'advance_percent' => 50,
        ]);

        $turf = Turf::where('name', 'Bandra RoofTop Arena')->firstOrFail();
        $wizardRes->assertRedirect(route('owner.turfs.show', $turf));
        $this->assertSame('draft', $turf->status);
        $this->assertTrue($turf->open_247);

        // Resume & Submit for Admin approval
        $this->actingAs($this->proUser)->post(route('owner.turfs.wizard.save', $turf), [
            'save_action' => 'submit',
            'wizard_step' => 6,
            'business_name' => 'Apex 7v7 Sports Hub',
            'name' => 'Bandra RoofTop Arena',
            'ground_type' => 'Hybrid Turf',
            'capacity' => 16,
            'city' => 'Mumbai',
            'address' => 'Pali Hill Rooftop, Bandra West',
            'base_rate_30min' => 1000,
        ])->assertRedirect(route('owner.turfs.show', $turf));

        $this->assertSame('pending', $turf->fresh()->status);

        // Add & Update Ground inside Turf
        $this->actingAs($this->proUser)->post(route('owner.turfs.grounds.store', $turf), [
            'name' => 'North Half Pitch',
            'sport_type' => 'Box Cricket',
            'surface_type' => 'Hybrid Turf',
            'size_label' => '90×50 ft',
            'capacity' => 14,
            'slot_rate_30min' => 900,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('grounds', ['turf_id' => $turf->id, 'name' => 'North Half Pitch']);
    }

    public function test_services_crud_and_30min_duration_validation(): void
    {
        $turf = $this->growthUser->owner->turfs()->firstOrFail();

        // Invalid duration (45 mins is not multiple of 30) fails validation
        $this->actingAs($this->growthUser)->post(route('owner.services.store'), [
            'turf_id' => $turf->id,
            'title' => 'Bad Duration Drill',
            'duration_minutes' => 45,
            'price' => 500,
            'status' => 'published',
        ])->assertSessionHasErrors('duration_minutes');

        // Valid 90-minute service succeeds
        $this->actingAs($this->growthUser)->post(route('owner.services.store'), [
            'turf_id' => $turf->id,
            'title' => 'Evening 90m League',
            'duration_minutes' => 90,
            'price' => 2400,
            'status' => 'published',
        ])->assertRedirect(route('owner.services.index'));

        $service = Service::where('title', 'Evening 90m League')->firstOrFail();
        $this->assertSame(3, $service->slotCount());

        $this->actingAs($this->growthUser)->patch(route('owner.services.toggle', $service))->assertRedirect();
        $this->assertSame('draft', $service->fresh()->status);
    }

    public function test_dynamic_form_builder_and_submissions_workflow(): void
    {
        $form = $this->growthUser->owner->customForms()->firstOrFail();
        $fields = [
            ['id' => 'f1', 'type' => 'players', 'label' => 'Squad Size', 'placeholder' => '11', 'required' => true, 'options' => []],
            ['id' => 'f2', 'type' => 'dropdown', 'label' => 'Ball Type', 'placeholder' => 'Select...', 'required' => false, 'options' => ['Tennis', 'Leather']],
        ];

        $this->actingAs($this->growthUser)->put(route('owner.forms.update', $form), [
            'name' => 'Updated Match Checkout',
            'turf_id' => $form->turf_id,
            'fields_json' => json_encode($fields),
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('Updated Match Checkout', $form->fresh()->name);
        $this->assertCount(2, $form->fresh()->fields);

        $this->actingAs($this->growthUser)->post(route('owner.forms.submissions.store', $form), [
            'submitter_name' => 'Rohan Shah',
            'submitter_email' => 'rohan@example.com',
            'submitter_phone' => '9825099111',
            'payload' => ['Squad Size' => 11, 'Ball Type' => 'Leather'],
        ])->assertRedirect(route('owner.forms.submissions'));

        $submission = FormSubmission::where('submitter_name', 'Rohan Shah')->firstOrFail();
        $this->actingAs($this->growthUser)->patch(route('owner.forms.submissions.status', $submission), [
            'status' => 'reviewed',
            'notes' => 'Confirmed equipment ready.',
        ])->assertRedirect();

        $this->assertSame('reviewed', $submission->fresh()->status);
    }

    public function test_staff_coupons_leads_communications_and_business_profile_work_end_to_end(): void
    {
        $owner = $this->proUser->owner;

        // Staff + Attendance
        $this->actingAs($this->proUser)->post(route('owner.staff.store'), [
            'name' => 'Suresh Yadav',
            'role_title' => 'Turf Caretaker',
            'phone' => '9811122334',
            'shift_label' => 'Morning',
            'shift_start' => '06:00',
            'shift_end' => '14:00',
            'working_days' => ['Mon', 'Tue', 'Wed'],
            'is_active' => '1',
        ])->assertRedirect(route('owner.staff.index'));

        $staff = StaffMember::where('name', 'Suresh Yadav')->firstOrFail();
        $this->actingAs($this->proUser)->post(route('owner.staff.attendance'), [
            'attendance_date' => '2026-12-01',
            'records' => [
                $staff->id => ['status' => 'present', 'check_in_time' => '05:58'],
            ],
        ])->assertRedirect();
        $this->assertDatabaseHas('staff_attendances', ['staff_member_id' => $staff->id, 'status' => 'present']);

        // Promo Coupon
        $this->actingAs($this->proUser)->post(route('owner.coupons.store'), [
            'code' => 'prowin25',
            'title' => 'Pro Launch',
            'discount_type' => 'percent',
            'discount_value' => 25,
            'min_order_amount' => 1000,
            'is_active' => '1',
        ])->assertRedirect(route('owner.coupons.index'));
        $this->assertDatabaseHas('coupons', ['owner_id' => $owner->id, 'code' => 'PROWIN25']);

        // Leads CRM + Note
        $this->actingAs($this->proUser)->post(route('owner.leads.store'), [
            'name' => 'Wipro Cricket XI',
            'phone' => '9820055443',
            'sport_interest' => 'Box Cricket',
            'source' => 'Website',
            'stage' => 'new',
            'estimated_value' => 12000,
        ])->assertRedirect(route('owner.leads.index'));

        $lead = Lead::where('name', 'Wipro Cricket XI')->firstOrFail();
        $this->actingAs($this->proUser)->patch(route('owner.leads.stage', $lead), ['stage' => 'converted'])->assertRedirect();
        $this->actingAs($this->proUser)->post(route('owner.leads.notes.store', $lead), ['note' => 'Booked weekend series.'])->assertRedirect();
        $this->assertSame('converted', $lead->fresh()->stage);

        // Communications SMTP + WhatsApp
        $this->actingAs($this->proUser)->put(route('owner.communications.smtp'), [
            'email_provider' => 'Gmail SMTP',
            'smtp_host' => 'smtp.gmail.com',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'from_email' => 'alerts@apexturf.test',
            'email_enabled' => '1',
        ])->assertRedirect();
        $this->actingAs($this->proUser)->post(route('owner.communications.test-email'), ['test_email' => 'alerts@apexturf.test'])->assertRedirect();
        $this->actingAs($this->proUser)->post(route('owner.communications.test-whatsapp'), ['test_phone' => '9820055443'])->assertRedirect();
        $this->assertDatabaseHas('communication_logs', ['owner_id' => $owner->id, 'channel' => 'email']);
        $this->assertDatabaseHas('communication_logs', ['owner_id' => $owner->id, 'channel' => 'whatsapp']);

        // Business Profile
        $this->actingAs($this->proUser)->put(route('owner.profile.update'), [
            'business_name' => 'Apex 7v7 Sports Hub LLP',
            'email' => 'pro@turfsaas.test',
            'phone' => '9000000004',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
        ])->assertRedirect(route('owner.profile.edit'));
        $this->assertSame('Apex 7v7 Sports Hub LLP', $owner->fresh()->business_name);
    }

    public function test_cross_tenant_isolation_prevents_accessing_other_owners_records(): void
    {
        $greenfieldTurf = Turf::where('owner_id', $this->growthUser->owner->id)->firstOrFail();
        $greenfieldService = Service::where('owner_id', $this->growthUser->owner->id)->firstOrFail();
        $greenfieldCoupon = Coupon::where('owner_id', $this->growthUser->owner->id)->firstOrFail();
        $greenfieldPayment = SubscriptionPayment::where('owner_id', $this->growthUser->owner->id)->firstOrFail();

        $this->actingAs($this->proUser)->get(route('owner.turfs.show', $greenfieldTurf))->assertStatus(403);
        $this->actingAs($this->proUser)->delete(route('owner.turfs.destroy', $greenfieldTurf))->assertStatus(403);
        $this->actingAs($this->proUser)->patch(route('owner.services.toggle', $greenfieldService))->assertStatus(403);
        $this->actingAs($this->proUser)->patch(route('owner.coupons.toggle', $greenfieldCoupon))->assertStatus(403);
        $this->actingAs($this->proUser)->get(route('owner.subscription.receipt', $greenfieldPayment))->assertStatus(403);
    }

    public function test_wizard_and_owner_scheduling_views_render_ordered_30min_time_pickers(): void
    {
        $proOwner = $this->proUser->owner;
        $turf = Turf::where('owner_id', $proOwner->id)->firstOrFail();

        // Simulate MySQL alphabetical/length-sorted JSON keys and legacy loose "20" entry
        $turf->update([
            'open_247' => false,
            'weekly_hours' => [
                'friday' => ['open' => '06:00', 'close' => '23:00', 'is_closed' => false],
                'monday' => ['open' => '06:00', 'close' => '24:00', 'is_closed' => false],
                'wednesday' => ['open' => '07:00', 'close' => '20', 'is_closed' => false],
            ],
        ]);

        $ordered = $turf->fresh()->orderedWeeklyHours();
        $this->assertSame(
            ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'],
            array_keys($ordered)
        );
        $this->assertSame('20:00', $ordered['wednesday']['close']);

        // Slot availability still resolves safely even if DB row has "20"
        $wednesday = now()->next(\Carbon\CarbonInterface::WEDNESDAY);
        $slots = app(\App\Services\Booking\SlotAvailabilityService::class)->getSlotsForDate($turf->fresh(), $wednesday);
        $this->assertTrue($slots['is_open']);
        $this->assertSame('07:00', $slots['slots'][0]['start_time']);

        // Wizard Step 3 & Step 4 render time-picker <select> dropdowns with 24:00 support
        $wizardRes = $this->actingAs($this->proUser)->get(route('owner.turfs.wizard.edit', $turf))->assertOk();
        $wizardRes->assertSee('<select name="weekly_hours[monday][open]"', false)
            ->assertSee('<select name="weekly_hours[wednesday][close]"', false)
            ->assertSee('<option value="20:00" selected', false)
            ->assertSee('<option value="24:00"', false)
            ->assertSee('<select name="peak_start_hour"', false)
            ->assertSee('<select name="peak_end_hour"', false)
            ->assertDontSee('<input type="text" name="weekly_hours', false);

        // Calendar order Check: Monday renders before Friday
        $html = $wizardRes->getContent();
        $this->assertLessThan(strpos($html, 'weekly_hours[friday][open]'), strpos($html, 'weekly_hours[monday][open]'));

        // Pricing rules modal and slot blocks view also use time-picker dropdowns
        $this->actingAs($this->proUser)->get(route('owner.turfs.show', $turf))
            ->assertOk()
            ->assertSee('<select name="start_time"', false)
            ->assertSee('<select name="end_time"', false);

        $this->actingAs($this->proUser)->get(route('owner.blocks.index'))
            ->assertOk()
            ->assertSee('<select name="start_time"', false)
            ->assertSee('<select name="end_time"', false);
    }
}
