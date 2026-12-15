<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Turf;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_marketing_homepage_renders_live_plans_features_and_approved_venues(): void
    {
        $approvedTurf = Turf::where('status', 'approved')->firstOrFail();

        $response = $this->get(route('home'));
        $response->assertOk()
            ->assertSee('YourTurf')
            ->assertSee('turf-hero-pitch.jpg')
            ->assertSee('marketing-agency-frustrated.svg')
            ->assertSee('marketing-owner-relaxed.jpg')
            ->assertSee('marketing-why-yourturf-complex.jpg')
            ->assertSee('marketing-players-booking.svg')
            ->assertSee('id="why-yourturf"', false)
            ->assertSee('Stop Double Bookings &amp; Fake Cash-on-Arrival Holds', false)
            ->assertSee('homepage.css', false)
            ->assertSee('Register Your Turf')
            ->assertSee('Explore Turfs')
            ->assertSee('Booking &amp; Availability Engine', false)
            ->assertSee('Leads &amp; Enquiry Capture', false)
            ->assertSee('Razorpay Integration &amp; Ledger', false)
            ->assertSee('Starter Base')
            ->assertSee('₹499')
            ->assertSee('Growth Services')
            ->assertSee('₹999')
            ->assertSee('Pro Scale')
            ->assertSee('₹1,999')
            ->assertSee($approvedTurf->name)
            ->assertSee('support@saimantech.in');
    }

    public function test_homepage_owner_and_plan_ctas_preselect_register_role_and_plan(): void
    {
        $growth = Plan::where('slug', 'growth-services')->firstOrFail();

        $response = $this->get(route('register', [
            'account_type' => 'owner',
            'plan_id' => $growth->id,
            'billing_cycle' => 'yearly',
        ]));

        $response->assertOk()
            ->assertSee('id="typeOwner" value="owner" checked', false)
            ->assertSee('value="' . $growth->id . '"', false)
            ->assertSee('value="yearly"', false);
    }
}
