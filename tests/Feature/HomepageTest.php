<?php

namespace Tests\Feature;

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

    public function test_marketing_homepage_renders_single_commission_pricing_and_approved_venues(): void
    {
        $approvedTurf = Turf::where('status', 'approved')->firstOrFail();

        $response = $this->get(route('home'));
        $response->assertOk()
            ->assertSee('YourTurf')
            ->assertSee('yourturf-logo.svg', false)
            ->assertSee('favicon.svg', false)
            ->assertSee('site.webmanifest', false)
            ->assertSee('favicon-32x32.png', false)
            ->assertSee('favicon.ico', false)
            ->assertSee('apple-touch-icon.png', false)
            ->assertSee('turf-hero-pitch.jpg')
            ->assertSee('marketing-agency-frustrated.svg')
            ->assertSee('marketing-owner-relaxed.jpg')
            ->assertSee('marketing-why-yourturf-complex.jpg')
            ->assertSee('marketing-players-booking.svg')
            ->assertSee('id="why-yourturf"', false)
            ->assertSee('Stop Double Bookings &amp; Fake Cash-on-Arrival Holds', false)
            ->assertSee('homepage.css', false)
            ->assertSee('Register Your Turf — ₹49')
            ->assertSee('Explore Turfs')
            ->assertSee('Booking &amp; Availability Engine', false)
            ->assertSee('Leads &amp; Enquiry Capture', false)
            ->assertSee('Payments, Wallet &amp; Withdrawals', false)
            ->assertSee('All-Inclusive Turf Partner')
            ->assertSee('4%')
            ->assertSee('₹49')
            ->assertSee('₹0/month')
            ->assertDontSee('Free Starter')
            ->assertDontSee('Starter Base')
            ->assertDontSee('Growth Services')
            ->assertDontSee('Pro Scale')
            ->assertDontSee('₹999')
            ->assertDontSee('₹2,499')
            ->assertDontSee('WhatsApp Booking Updates')
            ->assertDontSee('Custom Booking Form Builder')
            ->assertSee($approvedTurf->name)
            ->assertSee('support@saimantech.in');
    }

    public function test_homepage_owner_cta_preselects_register_role_as_free_account(): void
    {
        $response = $this->get(route('register', [
            'account_type' => 'owner',
        ]));

        $response->assertOk()
            ->assertSee('id="typeOwner" value="owner" checked', false)
            ->assertSee('₹49 one-time verification')
            ->assertDontSee('plan_id');
    }
}
