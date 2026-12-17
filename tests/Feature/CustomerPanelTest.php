<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\Turf;
use App\Models\TurfReview;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $otherCustomer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $this->otherCustomer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Rohan Shah',
            'email' => 'rohan.player@example.com',
        ]);
    }

    public function test_public_pages_render_yourturf_branding_and_live_approved_turfs(): void
    {
        $approvedTurf = Turf::where('status', 'approved')->firstOrFail();
        $pendingTurf = Turf::where('status', 'pending')->firstOrFail();

        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('YourTurf')
            ->assertSee('turf-hero-pitch.jpg')
            ->assertSee('Explore Turfs')
            ->assertSee($approvedTurf->name);

        $this->get(route('turfs.index', ['city' => 'Ahmedabad', 'sport' => 'Box Cricket']))
            ->assertStatus(200)
            ->assertSee('GreenField Sports Arena');

        $this->get(route('turfs.show', $approvedTurf))
            ->assertStatus(200)
            ->assertSee($approvedTurf->name)
            ->assertSee('₹' . number_format((float) $approvedTurf->base_rate_30min, 0));

        // Non-approved turfs must remain hidden on public venue detail
        $this->get(route('turfs.show', $pendingTurf))->assertStatus(404);
    }

    public function test_customer_panel_pages_render_and_role_isolation_holds(): void
    {
        $ticket = SupportTicket::where('user_id', $this->customer->id)->firstOrFail();

        $this->actingAs($this->customer)->get(route('customer.dashboard'))->assertStatus(200)->assertSee('Saved Favourite Turfs');
        $this->actingAs($this->customer)->get(route('customer.favourites.index'))->assertStatus(200);
        $this->actingAs($this->customer)->get(route('customer.reviews.index'))->assertStatus(200);
        $this->actingAs($this->customer)->get(route('customer.support.index'))->assertStatus(200);
        $this->actingAs($this->customer)->get(route('customer.support.show', $ticket))->assertStatus(200);
        $this->actingAs($this->customer)->get(route('customer.profile.edit'))->assertStatus(200);

        $owner = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $this->actingAs($owner)->get(route('customer.dashboard'))->assertStatus(403);
        $this->actingAs($this->customer)->get(route('owner.dashboard'))->assertStatus(403);
    }

    public function test_customer_can_toggle_favourite_turfs(): void
    {
        $turf = Turf::where('status', 'approved')->firstOrFail();

        // Initially seeded as favourite -> detach
        $this->actingAs($this->customer)->post(route('customer.favourites.toggle', $turf))->assertRedirect();
        $this->assertDatabaseMissing('turf_favourites', ['user_id' => $this->customer->id, 'turf_id' => $turf->id]);

        // Re-attach
        $this->actingAs($this->customer)->post(route('customer.favourites.toggle', $turf))->assertRedirect();
        $this->assertDatabaseHas('turf_favourites', ['user_id' => $this->customer->id, 'turf_id' => $turf->id]);
    }

    public function test_customer_can_create_edit_and_delete_reviews_with_isolation(): void
    {
        $approvedTurf = Turf::where('status', 'approved')->firstOrFail();
        $pendingTurf = Turf::where('status', 'pending')->firstOrFail();

        // Cannot review pending turf
        $this->actingAs($this->customer)->post(route('customer.reviews.store'), [
            'turf_id' => $pendingTurf->id,
            'rating' => 5,
            'comment' => 'Trying to review unapproved venue should fail validation.',
        ])->assertSessionHasErrors('turf_id');

        // Unbooked customer cannot post an unverified review
        $this->actingAs($this->otherCustomer)->post(route('customer.reviews.store'), [
            'turf_id' => $approvedTurf->id,
            'rating' => 4,
            'title' => 'Smooth pitch',
            'comment' => 'Trying to review without a booking should fail.',
        ])->assertSessionHasErrors('turf_id');

        // Create confirmed booking for otherCustomer -> verified review succeeds
        $booking = \App\Models\Booking::create([
            'booking_reference' => 'YT-2026-REV99',
            'owner_id' => $approvedTurf->owner_id,
            'turf_id' => $approvedTurf->id,
            'user_id' => $this->otherCustomer->id,
            'sport_name' => 'Box Cricket',
            'booking_date' => now()->subDay()->toDateString(),
            'starts_at' => now()->subDay()->setTime(18, 0),
            'ends_at' => now()->subDay()->setTime(19, 0),
            'slot_count' => 1,
            'duration_minutes' => 60,
            'customer_name' => $this->otherCustomer->name,
            'customer_phone' => '9820012345',
            'player_count' => 10,
            'slots_subtotal' => 1000,
            'total_amount' => 1000,
            'paid_amount' => 1000,
            'balance_amount' => 0,
            'status' => 'confirmed',
        ]);

        $this->actingAs($this->otherCustomer)->post(route('customer.reviews.store'), [
            'turf_id' => $approvedTurf->id,
            'rating' => 4,
            'title' => 'Smooth pitch',
            'comment' => 'Good grass carpet and timely staff assistance.',
        ])->assertRedirect(route('customer.reviews.index'));

        $review = TurfReview::where('user_id', $this->otherCustomer->id)->latest('id')->firstOrFail();
        $this->assertTrue($review->is_verified_booking);
        $this->assertSame((int) $booking->id, (int) $review->booking_id);

        // Cross-customer review edit/delete is blocked (403)
        $this->actingAs($this->customer)->delete(route('customer.reviews.destroy', $review))->assertStatus(403);

        // Owner of review can update and delete
        $this->actingAs($this->otherCustomer)->put(route('customer.reviews.update', $review), [
            'turf_id' => $approvedTurf->id,
            'rating' => 5,
            'title' => 'Updated headline',
            'comment' => 'Updated review text after night session floodlights check.',
        ])->assertRedirect(route('customer.reviews.index'));

        $this->assertSame(5, $review->fresh()->rating);

        $this->actingAs($this->otherCustomer)->delete(route('customer.reviews.destroy', $review))
            ->assertRedirect(route('customer.reviews.index'));
        $this->assertSoftDeleted('turf_reviews', ['id' => $review->id]);
    }

    public function test_customer_can_manage_support_tickets_and_other_customers_are_blocked(): void
    {
        $turf = Turf::where('status', 'approved')->firstOrFail();

        $res = $this->actingAs($this->customer)->post(route('customer.support.store'), [
            'turf_id' => $turf->id,
            'subject' => 'Locker Facility Inquiry',
            'category' => 'Venue Feedback',
            'priority' => 'normal',
            'message' => 'Are kit lockers available near Court A pavilion?',
        ]);

        $ticket = SupportTicket::where('subject', 'Locker Facility Inquiry')->firstOrFail();
        $res->assertRedirect(route('customer.support.show', $ticket));

        $this->actingAs($this->customer)->post(route('customer.support.reply', $ticket), [
            'message' => 'Please share locker dimensions if possible.',
        ])->assertRedirect();
        $this->assertCount(2, $ticket->messages()->get());

        // Cross-customer access blocked
        $this->actingAs($this->otherCustomer)->get(route('customer.support.show', $ticket))->assertStatus(403);

        $this->actingAs($this->customer)->patch(route('customer.support.close', $ticket))->assertRedirect();
        $this->assertSame('closed', $ticket->fresh()->status);
    }

    public function test_customer_can_update_profile_and_password(): void
    {
        $this->actingAs($this->customer)->put(route('customer.profile.update'), [
            'name' => 'Priya Mehta Updated',
            'email' => 'customer@turfsaas.test',
            'phone' => '9825099999',
            'preferred_city' => 'Mumbai',
            'preferred_sport' => 'Football 7v7',
            'bio' => 'Corporate league organizer',
            'current_password' => 'password',
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])->assertRedirect(route('customer.profile.edit'));

        $fresh = $this->customer->fresh();
        $this->assertSame('Mumbai', $fresh->preferred_city);
        $this->assertTrue(Hash::check('newpass1234', $fresh->password));
    }
}
