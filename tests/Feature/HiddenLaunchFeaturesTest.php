<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Turf;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Promo Coupons, Staff & Attendance and Leads CRM are hidden at launch (config/features.php).
 */
class HiddenLaunchFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_modules_are_off_by_default(): void
    {
        $this->assertFalse(feature_enabled('coupons'));
        $this->assertFalse(feature_enabled('staff'));
        $this->assertFalse(feature_enabled('leads'));
    }

    public function test_owner_panel_hides_links_and_widgets_for_hidden_modules(): void
    {
        $this->actingAs(User::where('email', 'owner@turfsaas.test')->firstOrFail());

        $this->get(route('owner.dashboard'))
            ->assertOk()
            ->assertDontSee(route('owner.coupons.index'), false)
            ->assertDontSee(route('owner.staff.index'), false)
            ->assertDontSee(route('owner.leads.index'), false)
            ->assertDontSee('Staff Accounts')
            ->assertDontSee('Open Lead Pipeline')
            ->assertSee('New Enquiries');

        $this->get(route('owner.analytics.index'))
            ->assertOk()
            ->assertDontSee('Lead Conversion Rate')
            ->assertDontSee('Lead Pipeline Stage Distribution')
            ->assertSee('Venue Enquiries');

        $csv = $this->get(route('owner.analytics.export'))->assertOk()->streamedContent();
        $this->assertStringNotContainsString('LEADS PIPELINE SUMMARY', $csv);
    }

    public function test_hidden_module_pages_and_actions_return_404(): void
    {
        $this->actingAs(User::where('email', 'owner@turfsaas.test')->firstOrFail());

        $this->get(route('owner.coupons.index'))->assertNotFound();
        $this->get(route('owner.staff.index'))->assertNotFound();
        $this->get(route('owner.leads.index'))->assertNotFound();

        $this->post(route('owner.coupons.store'), ['code' => 'NEW10'])->assertNotFound();
        $this->post(route('owner.staff.store'), ['name' => 'Ravi'])->assertNotFound();
        $this->post(route('owner.leads.store'), ['name' => 'Lead'])->assertNotFound();
    }

    public function test_checkout_hides_coupon_field_and_ignores_submitted_codes(): void
    {
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $this->actingAs($customer);

        $date = Carbon::parse('next monday')->startOfDay();
        $this->post(route('turfs.book.hold', $turf), [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [
                $date->copy()->setTime(14, 0)->format('Y-m-d H:i'),
                $date->copy()->setTime(15, 0)->format('Y-m-d H:i'),
            ],
            'player_count' => 10,
        ]);
        $booking = Booking::where('user_id', $customer->id)->latest('id')->firstOrFail();

        $this->get(route('customer.bookings.checkout.details', $booking))
            ->assertOk()
            ->assertDontSee('name="coupon_code"', false);

        // TURF10 is a valid seeded coupon, but it must not apply while coupons are hidden.
        $this->post(route('customer.bookings.checkout.details.save', $booking), [
            'customer_name' => $customer->name,
            'customer_phone' => '9000000003',
            'player_count' => 10,
            'coupon_code' => 'TURF10',
        ])->assertRedirect(route('customer.bookings.checkout.payment', $booking));

        $booking->refresh();
        $this->assertNull($booking->coupon_id);
        $this->assertEquals(0.0, (float) $booking->discount_amount);
    }

    public function test_modules_come_back_when_switched_on(): void
    {
        config(['features.coupons' => true, 'features.staff' => true, 'features.leads' => true]);
        $this->actingAs(User::where('email', 'owner@turfsaas.test')->firstOrFail());

        $this->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee(route('owner.coupons.index'), false)
            ->assertSee(route('owner.staff.index'), false)
            ->assertSee(route('owner.leads.index'), false);

        $this->get(route('owner.coupons.index'))->assertOk();
        $this->get(route('owner.staff.index'))->assertOk();
        $this->get(route('owner.leads.index'))->assertOk();
    }
}
