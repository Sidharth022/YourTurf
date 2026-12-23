<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\Owner;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_and_turfs_pages_render_successfully(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('Explore Turfs');
        $this->get('/turfs')->assertStatus(200);
    }

    public function test_customer_registration_is_free_and_redirects_to_customer_dashboard(): void
    {
        Mail::fake();
        $capturedOtp = null;

        $response = $this->post('/register', [
            'account_type' => 'customer',
            'name' => 'Priya Mehta',
            'email' => 'priya@example.com',
            'phone' => '9876500001',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('otp.verify.show'));
        $this->assertDatabaseHas('users', ['email' => 'priya@example.com', 'role' => 'customer', 'email_verified_at' => null]);

        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;

            return $mail->hasTo('priya@example.com');
        });

        $this->post(route('otp.verify.submit'), ['otp' => $capturedOtp])
            ->assertRedirect(route('customer.dashboard'));
        $this->assertNotNull(User::where('email', 'priya@example.com')->firstOrFail()->email_verified_at);
    }

    public function test_owner_registration_requires_49_verification_payment_after_email_otp(): void
    {
        Mail::fake();
        $capturedOtp = null;
        $this->seed([SettingSeeder::class, DatabaseSeeder::class]);

        $response = $this->post('/register', [
            'account_type' => 'owner',
            'business_name' => 'Apex Turf Club',
            'city' => 'Ahmedabad',
            'name' => 'Rahul Sharma',
            'email' => 'rahul@example.com',
            'phone' => '9876543210',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('otp.verify.show'));

        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;

            return $mail->hasTo('rahul@example.com');
        });

        $this->post(route('otp.verify.submit'), ['otp' => $capturedOtp])
            ->assertRedirect(route('owner.registration.checkout'));

        $this->assertDatabaseHas('users', ['email' => 'rahul@example.com', 'role' => 'owner']);
        $this->assertDatabaseHas('owners', [
            'business_name' => 'Apex Turf Club',
            'status' => 'pending',
            'verification_fee_paid' => false,
        ]);

        // Unpaid pending owner is gated away from owner dashboard
        $this->get(route('owner.dashboard'))->assertRedirect(route('owner.registration.checkout'));

        $verificationPayment = \App\Models\SubscriptionPayment::where('is_verification_fee', true)
            ->where('status', 'pending')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(49.0, (float) $verificationPayment->total_amount);

        $this->get(route('owner.registration.checkout'))
            ->assertOk()
            ->assertSee('49');

        $this->post(route('owner.registration.pay'), [
            'payment_id' => $verificationPayment->id,
            'payment_method' => 'razorpay_upi',
        ])->assertRedirect(route('owner.dashboard'));

        $this->assertDatabaseHas('owners', [
            'business_name' => 'Apex Turf Club',
            'status' => 'active',
            'verification_fee_paid' => true,
        ]);
        $this->get(route('owner.dashboard'))->assertStatus(200);
    }

    public function test_role_middleware_blocks_cross_role_access(): void
    {
        $this->seed([RolePermissionSeeder::class]);

        $customer = User::factory()->create(['role' => 'customer']);
        $ownerUser = User::factory()->create(['role' => 'owner']);
        Owner::create([
            'user_id' => $ownerUser->id,
            'business_name' => 'Owner One Turf',
            'slug' => 'owner-one-turf',
            'status' => 'active',
            'verification_fee_paid' => true,
        ]);

        $this->actingAs($customer)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($customer)->get('/owner/dashboard')->assertStatus(403);
        $this->actingAs($customer)->get('/customer/dashboard')->assertStatus(200);

        $this->actingAs($ownerUser)->get('/owner/dashboard')->assertStatus(200);
        $this->actingAs($ownerUser)->get('/admin/dashboard')->assertStatus(403);
    }

    public function test_slot_helper_generates_48_thirty_minute_slots_for_24_hours(): void
    {
        $slots = generate_30min_slots('00:00', '24:00');

        $this->assertCount(48, $slots);
        $this->assertSame('00:00', $slots[0]['start']);
        $this->assertSame('00:30', $slots[0]['end']);
        $this->assertSame('23:30', $slots[47]['start']);
        $this->assertSame('24:00', $slots[47]['end']);
    }
}
