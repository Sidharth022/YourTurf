<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthOtpAndPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_register_sends_otp_blocks_unverified_login_and_verifies_valid_otp(): void
    {
        Mail::fake();
        $capturedOtp = null;

        // 1. Register sends OTP email and redirects to /verify-otp (user is NOT logged in yet)
        $this->post('/register', [
            'account_type' => 'customer',
            'name' => 'Neha Verma',
            'email' => 'neha@example.com',
            'phone' => '9876501122',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('otp.verify.show'));

        $this->assertGuest();

        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;

            return $mail->hasTo('neha@example.com') && strlen($mail->otp) === 6;
        });

        // 2. Attempting to log in before OTP verification redirects back to /verify-otp
        $this->post('/login', [
            'email' => 'neha@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('otp.verify.show'));
        $this->assertGuest();

        // 3. Wrong OTP fails and increments attempt count
        $wrongOtp = $capturedOtp === '111111' ? '222222' : '111111';
        $this->post(route('otp.verify.submit'), ['otp' => $wrongOtp])
            ->assertSessionHasErrors('otp');
        $this->assertSame(1, EmailOtp::where('email', 'neha@example.com')->firstOrFail()->attempts);
        $this->assertGuest();

        // 4. Correct OTP verifies user, logs in, and redirects to customer dashboard
        $this->post(route('otp.verify.submit'), ['otp' => $capturedOtp])
            ->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticated();
        $this->assertNotNull(User::where('email', 'neha@example.com')->firstOrFail()->email_verified_at);
    }

    public function test_otp_resend_enforces_cooldown_and_issues_fresh_code(): void
    {
        Mail::fake();
        $firstOtp = null;
        $secondOtp = null;

        $this->post('/register', [
            'account_type' => 'customer',
            'name' => 'Amit Patel',
            'email' => 'amit@example.com',
            'phone' => '9876502233',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('otp.verify.show'));

        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$firstOtp) {
            $firstOtp = $mail->otp;

            return true;
        });

        // Immediate resend blocked by 60-second cooldown
        $this->post(route('otp.verify.resend'))
            ->assertSessionHas('warning');

        // Advance time beyond 60s cooldown and resend
        $this->travel(65)->seconds();
        $this->post(route('otp.verify.resend'))
            ->assertSessionHas('success');

        Mail::assertSentCount(2);
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$secondOtp) {
            $secondOtp = $mail->otp;

            return true;
        });

        $this->post(route('otp.verify.submit'), ['otp' => $secondOtp])
            ->assertRedirect(route('customer.dashboard'));
    }

    public function test_re_registering_unverified_email_reuses_pending_account_and_resends_otp(): void
    {
        Mail::fake();

        $this->post('/register', [
            'account_type' => 'customer',
            'name' => 'Riya Old',
            'email' => 'riya@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('otp.verify.show'));

        $this->post('/register', [
            'account_type' => 'customer',
            'name' => 'Riya Updated',
            'email' => 'riya@example.com',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect(route('otp.verify.show'));

        $this->assertSame(1, User::where('email', 'riya@example.com')->count());
        $this->assertSame('Riya Updated', User::where('email', 'riya@example.com')->firstOrFail()->name);
    }

    public function test_forgot_and_reset_password_flow_updates_password_and_allows_login(): void
    {
        Notification::fake();

        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();

        $this->get(route('login'))->assertOk()->assertSee('Forgot password?');
        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), ['email' => $customer->email])
            ->assertSessionHas('status');

        $resetToken = null;
        Notification::assertSentTo($customer, ResetPasswordNotification::class, function ($notification) use (&$resetToken) {
            $resetToken = $notification->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $resetToken, 'email' => $customer->email]))
            ->assertOk()
            ->assertSee('Reset your password');

        $this->post(route('password.update'), [
            'token' => $resetToken,
            'email' => $customer->email,
            'password' => 'FreshSecret123',
            'password_confirmation' => 'FreshSecret123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('FreshSecret123', $customer->fresh()->password));

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'FreshSecret123',
        ])->assertRedirect(route('customer.dashboard'));
    }
}
