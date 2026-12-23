<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Owner;
use App\Models\OwnerWalletTransaction;
use App\Models\OwnerWithdrawal;
use App\Models\PaymentGatewaySetting;
use App\Models\Setting;
use App\Models\Turf;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Services\OwnerVerificationService;
use App\Services\WalletService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MarketplaceWalletAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected PaymentGatewaySetting $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->gateway = PaymentGatewaySetting::where('provider', 'razorpay')->firstOrFail();
        $this->gateway->update([
            'key_id' => 'rzp_test_U8FUzygf9YLjfK',
            'key_secret' => 'whZZ4gBvsnQ5dw9BZq0pfPTt',
            'webhook_secret' => 'whsec_test_turfsaas_12345',
            'mode' => 'test',
            'is_active' => true,
        ]);
    }

    public function test_owner_registration_charges_49_verification_blocks_duplicate_phone_and_activates_on_payment(): void
    {
        Mail::fake();
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_VerifyMP49',
                'entity' => 'order',
                'amount' => 4900,
                'currency' => 'INR',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_VerifyMP49' => Http::response([
                'id' => 'pay_VerifyMP49',
                'order_id' => 'order_VerifyMP49',
                'status' => 'captured',
                'amount' => 4900,
                'method' => 'upi',
            ], 200),
        ]);
        $capturedOtp = null;
        $this->post('/register', [
            'account_type' => 'owner',
            'business_name' => 'Verified Partner Arena',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'name' => 'Kiran Joshi',
            'email' => 'kiran.free@example.com',
            'phone' => '9876501122',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('otp.verify.show'));

        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;

            return $mail->hasTo('kiran.free@example.com');
        });

        $this->post(route('otp.verify.submit'), ['otp' => $capturedOtp])
            ->assertRedirect(route('owner.registration.checkout'));

        $owner = Owner::where('email', 'kiran.free@example.com')->firstOrFail();
        $this->assertSame('pending', $owner->status);
        $this->assertFalse((bool) $owner->verification_fee_paid);

        $verificationPayment = \App\Models\SubscriptionPayment::where('owner_id', $owner->id)
            ->where('is_verification_fee', true)
            ->firstOrFail();
        $this->assertSame(49.0, (float) $verificationPayment->total_amount);

        $sig = hash_hmac('sha256', 'order_VerifyMP49|pay_VerifyMP49', 'whZZ4gBvsnQ5dw9BZq0pfPTt');

        $this->post(route('owner.registration.pay'), [
            'payment_id' => $verificationPayment->id,
            'payment_method' => 'razorpay_upi',
            'razorpay_order_id' => 'order_VerifyMP49',
            'razorpay_payment_id' => 'pay_VerifyMP49',
            'razorpay_signature' => $sig,
        ])->assertRedirect(route('owner.dashboard'));

        $owner->refresh();
        $this->assertSame('active', $owner->status);
        $this->assertTrue((bool) $owner->verification_fee_paid);

        // Duplicate phone cannot register another owner account
        auth()->logout();
        $this->post('/register', [
            'account_type' => 'owner',
            'business_name' => 'Clone Free Arena',
            'city' => 'Surat',
            'name' => 'Fake User',
            'email' => 'clone.free@example.com',
            'phone' => '+91 98765 01122',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('phone');
    }

    public function test_mobile_otp_auto_publishes_unique_turf_flags_duplicates_and_enforces_platform_floor(): void
    {
        Setting::setValue('min_on_arrival_percent', '20', 'pricing', 'number');
        $owner1 = $this->createActiveOwner('owner1.free@example.com', '9811111111');
        $owner2 = $this->createActiveOwner('owner2.free@example.com', '9822222222');

        // Verify mobile OTP for owner1
        $verification = app(OwnerVerificationService::class);
        $issued = $verification->sendPhoneOtp($owner1, '9811111111');
        $this->actingAs($owner1->user)
            ->post(route('owner.profile.phone-otp.verify'), ['otp' => $issued['otp']])
            ->assertRedirect(route('owner.profile.edit'));
        $this->assertNotNull($owner1->fresh()->phone_verified_at);

        // Submit unique turf on owner1 -> Auto-Published without manual admin wait
        $this->actingAs($owner1->user)->post(route('owner.turfs.wizard.save'), [
            'save_action' => 'submit',
            'wizard_step' => 6,
            'business_name' => $owner1->business_name,
            'name' => 'Surat Prime Box Turf',
            'ground_type' => 'Artificial Grass',
            'capacity' => 16,
            'city' => 'Surat',
            'address' => 'Plot 99, Vesu Canal Road, Near VIP Plaza',
            'base_rate_30min' => 500,
            'on_arrival_min_percent' => 0, // Should be floored to 20% by Admin min_on_arrival_percent!
        ])->assertRedirect();

        $turf1 = Turf::where('name', 'Surat Prime Box Turf')->firstOrFail();
        $this->assertSame('approved', $turf1->status);
        $this->assertTrue($turf1->auto_approved);
        $this->assertSame(20, $turf1->onArrivalMinPercent());
        $this->get(route('turfs.index'))->assertOk()->assertSee('Surat Prime Box Turf');

        // Owner cannot lower on-arrival deposit below Admin platform floor via payment rules endpoint
        $this->actingAs($owner1->user)
            ->patch(route('owner.turfs.payment-rules.update', $turf1), [
                'advance_percent' => 50,
                'on_arrival_min_percent' => 0,
                'online_payment_enabled' => 1,
                'offline_payment_enabled' => 1,
            ])
            ->assertSessionHasErrors('on_arrival_min_percent');

        // Verified owner can freely add unlimited turfs without subscription quota locks
        $this->actingAs($owner1->user)->get(route('owner.turfs.wizard.create'))->assertOk();

        // Owner2 verifies mobile OTP and submits exact same address -> Flagged 'pending' for Admin
        $issued2 = $verification->sendPhoneOtp($owner2, '9822222222');
        $this->assertTrue($verification->verifyPhoneOtp($owner2->fresh(), $issued2['otp']));

        $this->actingAs($owner2->user)->post(route('owner.turfs.wizard.save'), [
            'save_action' => 'submit',
            'wizard_step' => 6,
            'business_name' => $owner2->business_name,
            'name' => 'Duplicate Vesu Turf Claim',
            'ground_type' => 'Artificial Grass',
            'capacity' => 16,
            'city' => 'Surat',
            'address' => 'Plot 99, Vesu Canal Road, Near VIP Plaza',
            'base_rate_30min' => 500,
        ])->assertRedirect();

        $dupTurf = Turf::where('name', 'Duplicate Vesu Turf Claim')->firstOrFail();
        $this->assertSame('pending', $dupTurf->status);
        $this->assertFalse($dupTurf->auto_approved);
    }

    public function test_booking_collects_convenience_fee_credits_pending_wallet_releases_after_t2_and_allows_withdrawal(): void
    {
        $admin = User::where('email', 'admin@turfsaas.test')->firstOrFail();
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $owner = $this->createActiveOwner('wallet.owner@example.com', '9833333333');

        $turf = Turf::create([
            'owner_id' => $owner->id,
            'name' => 'Wallet Verified Arena',
            'slug' => 'wallet-verified-arena',
            'city' => 'Vadodara',
            'address' => 'Alkapuri Main Ring Road 12',
            'ground_type' => 'Artificial Grass',
            'capacity' => 18,
            'open_247' => true,
            'weekly_hours' => Turf::defaultWeeklyHours(),
            'base_rate_30min' => 1000,
            'peak_rate_30min' => 1000,
            'weekend_rate_30min' => 1000,
            'advance_percent' => 50,
            'on_arrival_min_percent' => 20,
            'slot_interval_minutes' => 60,
            'min_slots' => 1,
            'auto_confirm' => true,
            'online_payment_enabled' => true,
            'offline_payment_enabled' => true,
            'status' => 'approved',
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_WalletBooking01', 'status' => 'created'], 200),
            'https://api.razorpay.com/v1/payments/pay_WalletBooking01' => Http::response([
                'id' => 'pay_WalletBooking01',
                'order_id' => 'order_WalletBooking01',
                'status' => 'captured',
                'method' => 'upi',
            ], 200),
        ]);

        $bookingService = app(BookingService::class);
        $date = Carbon::parse('next tuesday')->startOfDay();
        $booking = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$date->copy()->setTime(10, 0)->format('Y-m-d H:i')], // 1hr = ₹2,000
        ]);

        // Step 4 prepares Razorpay order with 2.5% convenience fee (₹50) -> total ₹2,050
        $orderRes = $bookingService->prepareRazorpayBookingOrder($booking, 'online_full', 'razorpay_upi');
        $this->assertSame(2000.0, (float) $orderRes['turf_amount']);
        $this->assertSame(50.0, (float) $orderRes['convenience_fee']);
        $this->assertSame(2050.0, (float) $orderRes['charge_amount']);
        $this->assertSame(205000, (int) $orderRes['amount_paise']);

        $sig = hash_hmac('sha256', 'order_WalletBooking01|pay_WalletBooking01', 'whZZ4gBvsnQ5dw9BZq0pfPTt');
        $finalized = $bookingService->finalizeBookingPayment(
            $booking,
            'online_full',
            'razorpay_upi',
            'order_WalletBooking01',
            'pay_WalletBooking01',
            $sig
        );

        // 4% of ₹2,000 = ₹80 commission -> ₹1,920 credited to Owner Pending Wallet
        $this->assertSame(50.0, (float) $finalized->convenience_fee);
        $this->assertSame(80.0, (float) $finalized->platform_commission);
        $this->assertSame(1920.0, (float) $finalized->owner_earning);
        $this->assertSame(1920.0, $owner->pendingBalance());
        $this->assertSame(0.0, $owner->availableBalance());

        // Automation BEFORE T+2 / match-end does NOT release funds early
        $this->artisan('app:process-automation')->assertExitCode(0);
        $this->assertSame(1920.0, $owner->pendingBalance());
        $this->assertSame(0.0, $owner->availableBalance());

        // Advance past match completion + T+2 settlement
        Carbon::setTestNow($finalized->ends_at->copy()->addDays(3));
        try {
            $this->artisan('app:process-automation')->assertExitCode(0);
            $this->assertSame(0.0, $owner->pendingBalance());
            $this->assertSame(1920.0, $owner->availableBalance());

            // Owner saves Bank + PAN KYC and requests 2 withdrawals (₹1,200 + ₹600)
            $this->actingAs($owner->user)->put(route('owner.wallet.payout-details'), [
                'bank_account_holder' => 'Wallet Arena Pvt Ltd',
                'pan_number' => 'ABCDE1234F',
                'bank_account_number' => '123456789012',
                'bank_ifsc' => 'HDFC0001234',
                'upi_id' => 'wallet@hdfcbank',
            ])->assertRedirect(route('owner.wallet.index'));

            $this->assertTrue($owner->fresh()->payoutReady());

            $this->actingAs($owner->user)->post(route('owner.wallet.withdraw'), [
                'amount' => 1200,
                'owner_notes' => 'First payout batch',
            ])->assertRedirect(route('owner.wallet.index'));

            $this->actingAs($owner->user)->post(route('owner.wallet.withdraw'), [
                'amount' => 600,
                'owner_notes' => 'Second payout batch',
            ])->assertRedirect(route('owner.wallet.index'));

            $this->assertSame(120.0, $owner->availableBalance());

            $wPaid = OwnerWithdrawal::where('owner_id', $owner->id)->where('amount', 1200)->firstOrFail();
            $wReject = OwnerWithdrawal::where('owner_id', $owner->id)->where('amount', 600)->firstOrFail();

            // Admin views payouts, marks first paid with UTR, rejects second (refunding ₹600 back to Available)
            $this->actingAs($admin)->get(route('admin.payouts.index'))
                ->assertOk()
                ->assertSee($wPaid->withdrawal_reference);

            $this->actingAs($admin)->post(route('admin.payouts.mark-paid', $wPaid), [
                'utr_number' => 'UTR20261221001',
            ])->assertRedirect();

            $this->assertSame('paid', $wPaid->fresh()->status);
            $this->assertSame('UTR20261221001', $wPaid->fresh()->utr_number);
            $this->assertSame(1200.0, $owner->totalWithdrawn());

            $this->actingAs($admin)->post(route('admin.payouts.reject', $wReject), [
                'admin_notes' => 'Test bank verification rejection',
            ])->assertRedirect();

            $this->assertSame('rejected', $wReject->fresh()->status);
            $this->assertSame(720.0, $owner->availableBalance());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_booking_cancellation_reverses_owner_pending_wallet_credit(): void
    {
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $owner = $this->createActiveOwner('refund.owner@example.com', '9844444444');

        $turf = Turf::create([
            'owner_id' => $owner->id,
            'name' => 'Refund Reversal Arena',
            'slug' => 'refund-reversal-arena',
            'city' => 'Rajkot',
            'address' => 'Kalavad Road 77',
            'ground_type' => 'Artificial Grass',
            'capacity' => 14,
            'open_247' => true,
            'weekly_hours' => Turf::defaultWeeklyHours(),
            'base_rate_30min' => 500,
            'peak_rate_30min' => 500,
            'weekend_rate_30min' => 500,
            'slot_interval_minutes' => 60,
            'min_slots' => 1,
            'auto_confirm' => true,
            'online_payment_enabled' => true,
            'offline_payment_enabled' => true,
            'status' => 'approved',
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_RefundRev01', 'status' => 'created'], 200),
            'https://api.razorpay.com/v1/payments/pay_RefundRev01' => Http::response([
                'id' => 'pay_RefundRev01',
                'order_id' => 'order_RefundRev01',
                'status' => 'captured',
                'method' => 'card',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_RefundRev01/refund' => Http::response([
                'id' => 'rfnd_WalletRev01',
                'status' => 'processed',
            ], 200),
        ]);

        $bookingService = app(BookingService::class);
        $date = Carbon::parse('next wednesday')->startOfDay();
        $booking = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$date->copy()->setTime(15, 0)->format('Y-m-d H:i')], // ₹1,000 -> ₹25 conv fee -> ₹40 comm -> ₹960 owner earning
        ]);

        $bookingService->prepareRazorpayBookingOrder($booking, 'online_full', 'razorpay_card');
        $sig = hash_hmac('sha256', 'order_RefundRev01|pay_RefundRev01', 'whZZ4gBvsnQ5dw9BZq0pfPTt');
        $bookingService->finalizeBookingPayment($booking, 'online_full', 'razorpay_card', 'order_RefundRev01', 'pay_RefundRev01', $sig);

        $this->assertSame(960.0, $owner->pendingBalance());

        $bookingService->cancelBooking($booking->fresh(), 'Player cancelled ahead of match');

        $this->assertSame(0.0, $owner->pendingBalance());
        $this->assertSame(0.0, $owner->availableBalance());
        $this->assertDatabaseHas('owner_wallet_transactions', [
            'owner_id' => $owner->id,
            'booking_id' => $booking->id,
            'type' => 'debit_refund',
            'pending_delta' => -960.00,
        ]);
    }

    public function test_single_platform_commission_applies_and_is_configurable_in_admin_settings(): void
    {
        $admin = User::where('email', 'admin@turfsaas.test')->firstOrFail();
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $owner = User::where('email', 'owner@turfsaas.test')->firstOrFail()->owner;

        $turf = Turf::create([
            'owner_id' => $owner->id,
            'name' => 'Single Commission Arena',
            'slug' => 'single-commission-arena',
            'city' => 'Ahmedabad',
            'address' => 'CG Road 12',
            'ground_type' => 'Artificial Grass',
            'capacity' => 14,
            'open_247' => true,
            'weekly_hours' => Turf::defaultWeeklyHours(),
            'base_rate_30min' => 500,
            'peak_rate_30min' => 500,
            'weekend_rate_30min' => 500,
            'slot_interval_minutes' => 60,
            'min_slots' => 1,
            'auto_confirm' => true,
            'online_payment_enabled' => true,
            'offline_payment_enabled' => true,
            'status' => 'approved',
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::sequence()
                ->push(['id' => 'order_CommDefault01', 'status' => 'created'], 200)
                ->push(['id' => 'order_CommUpdated02', 'status' => 'created'], 200),
            'https://api.razorpay.com/v1/payments/pay_CommDefault01' => Http::response([
                'id' => 'pay_CommDefault01', 'order_id' => 'order_CommDefault01', 'status' => 'captured', 'method' => 'upi',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_CommUpdated02' => Http::response([
                'id' => 'pay_CommUpdated02', 'order_id' => 'order_CommUpdated02', 'status' => 'captured', 'method' => 'upi',
            ], 200),
        ]);

        $bookingService = app(BookingService::class);
        $date = Carbon::parse('next thursday')->startOfDay();

        // Default: 4% commission on ₹1,000 = ₹40 -> ₹960 owner earning, ₹25 convenience fee -> ₹1,025 charge
        $b1 = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$date->copy()->setTime(11, 0)->format('Y-m-d H:i')],
        ]);
        $order1 = $bookingService->prepareRazorpayBookingOrder($b1, 'online_full', 'razorpay_upi');
        $this->assertSame(25.0, (float) $order1['convenience_fee']);
        $this->assertSame(1025.0, (float) $order1['charge_amount']);

        $sig1 = hash_hmac('sha256', 'order_CommDefault01|pay_CommDefault01', 'whZZ4gBvsnQ5dw9BZq0pfPTt');
        $final1 = $bookingService->finalizeBookingPayment($b1, 'online_full', 'razorpay_upi', 'order_CommDefault01', 'pay_CommDefault01', $sig1);
        $this->assertSame(4.0, (float) $final1->commission_percent);
        $this->assertSame(40.0, (float) $final1->platform_commission);
        $this->assertSame(960.0, (float) $final1->owner_earning);

        // Admin configures single 5% commission and ₹0 convenience fee from Platform Settings
        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('platform_commission_percent')
            ->assertSee('convenience_fee_percent')
            ->assertSee('min_on_arrival_percent');

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'site_name' => 'YourTurf',
            'company_name' => 'SaimanTech',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'timezone' => 'Asia/Kolkata',
            'gst_percentage' => 18,
            'owner_signup_verification_fee' => 49,
            'platform_commission_percent' => 5,
            'convenience_fee_percent' => 0,
            'min_convenience_fee' => 0,
            'min_on_arrival_percent' => 10,
        ])->assertRedirect();

        $b2 = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$date->copy()->setTime(13, 0)->format('Y-m-d H:i')],
        ]);
        $order2 = $bookingService->prepareRazorpayBookingOrder($b2, 'online_full', 'razorpay_upi');
        $this->assertSame(0.0, (float) $order2['convenience_fee']);
        $this->assertSame(1000.0, (float) $order2['charge_amount']);

        $sig2 = hash_hmac('sha256', 'order_CommUpdated02|pay_CommUpdated02', 'whZZ4gBvsnQ5dw9BZq0pfPTt');
        $final2 = $bookingService->finalizeBookingPayment($b2, 'online_full', 'razorpay_upi', 'order_CommUpdated02', 'pay_CommUpdated02', $sig2);
        $this->assertSame(5.0, (float) $final2->commission_percent);
        $this->assertSame(50.0, (float) $final2->platform_commission);
        $this->assertSame(950.0, (float) $final2->owner_earning);
    }

    private function createActiveOwner(string $email, string $phone): Owner
    {
        $user = User::factory()->create([
            'role' => 'owner',
            'email' => $email,
            'phone' => $phone,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return Owner::create([
            'user_id' => $user->id,
            'business_name' => 'Business ' . $user->id,
            'slug' => 'business-' . $user->id,
            'email' => $email,
            'phone' => $phone,
            'city' => 'Surat',
            'state' => 'Gujarat',
            'status' => 'active',
            'verification_fee_paid' => true,
        ])->fresh('user');
    }
}
