<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Owner;
use App\Models\PaymentGatewaySetting;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Turf;
use App\Models\User;
use App\Services\Booking\BookingService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RazorpayIntegrationTest extends TestCase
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

    public function test_owner_registration_uses_live_razorpay_order_and_rejects_missing_or_bad_signature(): void
    {
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpRegLive001',
                'entity' => 'order',
                'amount' => 49900,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_RzpRegLive001' => Http::response([
                'id' => 'pay_RzpRegLive001',
                'order_id' => 'order_RzpRegLive001',
                'status' => 'captured',
                'method' => 'upi',
            ], 200),
        ]);

        Mail::fake();
        $capturedOtp = null;
        $starterPlan = Plan::where('slug', 'starter-base')->firstOrFail();

        $this->post('/register', [
            'account_type' => 'owner',
            'business_name' => 'Live RZP Turf',
            'city' => 'Ahmedabad',
            'plan_id' => $starterPlan->id,
            'name' => 'Dev Owner',
            'email' => 'liveowner@example.com',
            'phone' => '9898989898',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('otp.verify.show'));

        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;

            return $mail->hasTo('liveowner@example.com');
        });

        $this->post(route('otp.verify.submit'), ['otp' => $capturedOtp])
            ->assertRedirect(route('owner.registration.checkout'));

        $payment = SubscriptionPayment::where('razorpay_order_id', 'order_RzpRegLive001')->firstOrFail();
        $this->assertSame('pending', $payment->status);

        // 1. Missing signature is rejected in live checkout mode
        $this->post(route('owner.registration.pay'), [
            'payment_id' => $payment->id,
            'payment_method' => 'razorpay_upi',
        ])->assertSessionHas('error');
        $this->assertSame('pending', $payment->fresh()->status);

        // 2. Tampered signature is rejected
        $this->post(route('owner.registration.pay'), [
            'payment_id' => $payment->id,
            'payment_method' => 'razorpay_upi',
            'razorpay_order_id' => 'order_RzpRegLive001',
            'razorpay_payment_id' => 'pay_RzpRegLive001',
            'razorpay_signature' => 'invalid_signature_value',
        ])->assertSessionHas('error');
        $this->assertSame('pending', $payment->fresh()->status);

        // 3. Valid HMAC-SHA256 signature activates owner and marks paid
        $validSig = hash_hmac('sha256', 'order_RzpRegLive001|pay_RzpRegLive001', 'whZZ4gBvsnQ5dw9BZq0pfPTt');

        $this->post(route('owner.registration.pay'), [
            'payment_id' => $payment->id,
            'payment_method' => 'razorpay_card',
            'razorpay_order_id' => 'order_RzpRegLive001',
            'razorpay_payment_id' => 'pay_RzpRegLive001',
            'razorpay_signature' => $validSig,
        ])->assertRedirect(route('owner.dashboard'));

        $fresh = $payment->fresh();
        $this->assertSame('paid', $fresh->status);
        $this->assertSame('pay_RzpRegLive001', $fresh->razorpay_payment_id);
        $this->assertSame($validSig, $fresh->razorpay_signature);
        $this->assertSame('razorpay_upi', $fresh->payment_method);
    }

    public function test_owner_subscription_upgrade_requires_razorpay_order_and_signature_verification(): void
    {
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_SubUpgrade999',
                'entity' => 'order',
                'amount' => 199900,
                'currency' => 'INR',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_SubUpgrade999' => Http::response([
                'id' => 'pay_SubUpgrade999',
                'order_id' => 'order_SubUpgrade999',
                'status' => 'captured',
                'method' => 'card',
            ], 200),
        ]);

        $growthUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $proPlan = Plan::where('slug', 'pro-scale')->firstOrFail();

        $this->actingAs($growthUser);

        // Step 1: Create pending order (must NOT cancel active Growth plan yet!)
        $orderRes = $this->postJson(route('owner.subscription.create-order'), [
            'plan_id' => $proPlan->id,
            'billing_cycle' => 'monthly',
        ])->assertOk()->assertJsonPath('order_id', 'order_SubUpgrade999');

        $paymentId = $orderRes->json('payment_id');
        $this->assertSame('growth-services', $growthUser->owner->fresh()->activeSubscription()->plan->slug);

        // Step 2: Verify valid HMAC-SHA256 signature switches to Pro Scale
        $validSig = hash_hmac('sha256', 'order_SubUpgrade999|pay_SubUpgrade999', 'whZZ4gBvsnQ5dw9BZq0pfPTt');

        $this->postJson(route('owner.subscription.verify'), [
            'payment_id' => $paymentId,
            'razorpay_order_id' => 'order_SubUpgrade999',
            'razorpay_payment_id' => 'pay_SubUpgrade999',
            'razorpay_signature' => $validSig,
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertSame('pro-scale', $growthUser->owner->fresh()->activeSubscription()->plan->slug);
        $this->assertDatabaseHas('subscription_payments', [
            'id' => $paymentId,
            'status' => 'paid',
            'razorpay_payment_id' => 'pay_SubUpgrade999',
            'payment_method' => 'razorpay_card',
        ]);
    }

    public function test_customer_booking_step4_creates_razorpay_order_verifies_signature_and_confirms_booking(): void
    {
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_BookLive777',
                'entity' => 'order',
                'amount' => 100000,
                'currency' => 'INR',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_BookLive777' => Http::response([
                'id' => 'pay_BookLive777',
                'order_id' => 'order_BookLive777',
                'status' => 'captured',
                'method' => 'netbanking',
            ], 200),
        ]);

        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $turf = Turf::where('status', 'approved')->firstOrFail();
        $date = Carbon::parse('next friday')->startOfDay();
        $slotKey = $date->copy()->setTime(10, 0)->format('Y-m-d H:i');

        $booking = app(BookingService::class)->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slotKey],
            'player_count' => 10,
        ]);

        $this->actingAs($customer);

        // Step 4A: Create pending Razorpay order
        $orderRes = $this->postJson(route('customer.bookings.checkout.razorpay-order', $booking), [
            'payment_option' => 'online_full',
            'payment_method' => 'razorpay_upi',
        ])->assertOk()
            ->assertJsonPath('order_id', 'order_BookLive777')
            ->assertJsonPath('key_id', 'rzp_test_U8FUzygf9YLjfK');

        $this->assertDatabaseHas('booking_payments', [
            'booking_id' => $booking->id,
            'gateway_order_id' => 'order_BookLive777',
            'status' => 'pending',
        ]);

        // Tampered signature must fail validation & keep booking held
        $this->post(route('customer.bookings.checkout.payment.complete', $booking), [
            'payment_option' => 'online_full',
            'payment_method' => 'razorpay_upi',
            'razorpay_order_id' => 'order_BookLive777',
            'razorpay_payment_id' => 'pay_BookLive777',
            'razorpay_signature' => 'wrong_sig',
        ])->assertSessionHasErrors('payment');
        $this->assertSame('held', $booking->fresh()->status);

        // Valid signature confirms booking cleanly
        $validSig = hash_hmac('sha256', 'order_BookLive777|pay_BookLive777', 'whZZ4gBvsnQ5dw9BZq0pfPTt');

        $this->post(route('customer.bookings.checkout.payment.complete', $booking), [
            'payment_option' => 'online_full',
            'payment_method' => 'razorpay_upi',
            'razorpay_order_id' => 'order_BookLive777',
            'razorpay_payment_id' => 'pay_BookLive777',
            'razorpay_signature' => $validSig,
        ])->assertRedirect(route('customer.bookings.confirmation', $booking));

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('paid', $booking->payment_status);

        $this->assertDatabaseHas('booking_payments', [
            'booking_id' => $booking->id,
            'gateway_order_id' => 'order_BookLive777',
            'gateway_payment_id' => 'pay_BookLive777',
            'gateway_signature' => $validSig,
            'method' => 'razorpay_netbanking',
            'status' => 'paid',
        ]);
    }

    public function test_razorpay_webhook_verifies_signature_and_reconciles_pending_booking_payment(): void
    {
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $turf = Turf::where('status', 'approved')->firstOrFail();
        $date = Carbon::parse('next saturday')->startOfDay();
        $slotKey = $date->copy()->setTime(11, 0)->format('Y-m-d H:i');

        $booking = app(BookingService::class)->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slotKey],
            'player_count' => 10,
        ]);

        $bookingPayment = BookingPayment::create([
            'booking_id' => $booking->id,
            'owner_id' => $booking->owner_id,
            'user_id' => $customer->id,
            'payment_reference' => 'PAY-WH-TEST-001',
            'gateway_order_id' => 'order_WhBooking001',
            'amount' => $booking->total_amount,
            'method' => 'razorpay_upi',
            'payment_kind' => 'full',
            'status' => 'pending',
        ]);

        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_WhCaptured001',
                        'order_id' => 'order_WhBooking001',
                        'method' => 'upi',
                        'status' => 'captured',
                    ],
                ],
            ],
        ]);

        // Bad webhook signature rejected with 401
        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => 'bad_webhook_sig',
        ], $payload)->assertStatus(401);

        // Valid webhook signature confirms payment & booking idempotently
        $whSig = hash_hmac('sha256', $payload, 'whsec_test_turfsaas_12345');
        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $whSig,
        ], $payload)->assertOk()->assertJsonPath('status', 'ok');

        $this->assertSame('paid', $bookingPayment->fresh()->status);
        $this->assertSame('pay_WhCaptured001', $bookingPayment->fresh()->gateway_payment_id);
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('paid', $booking->fresh()->payment_status);
    }

    public function test_owner_on_arrival_min_percent_requires_deposit_payment_before_booking_finalizes(): void
    {
        $ownerUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();

        // Owner sets custom 30% default advance and mandatory 10% online token for Pay on Arrival
        $this->actingAs($ownerUser)->patch(route('owner.turfs.payment-rules.update', $turf), [
            'advance_percent' => 30,
            'on_arrival_min_percent' => 10,
            'online_payment_enabled' => 1,
            'offline_payment_enabled' => 1,
        ])->assertRedirect(route('owner.turfs.show', $turf));

        $turf->refresh();
        $this->assertSame(30, $turf->advance_percent);
        $this->assertSame(10, $turf->onArrivalMinPercent());

        $date = Carbon::parse('next sunday')->startOfDay();
        $slotKey = $date->copy()->setTime(9, 0)->format('Y-m-d H:i');

        $booking = app(BookingService::class)->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slotKey],
            'player_count' => 10,
        ]);

        $total = (float) $booking->total_amount;
        $expectedDeposit = round($total * 0.10, 2);
        $expectedBalance = round($total - $expectedDeposit, 2);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_OnArrival10Pct',
                'entity' => 'order',
                'amount' => (int) round($expectedDeposit * 100),
                'currency' => 'INR',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_OnArrival10Pct' => Http::response([
                'id' => 'pay_OnArrival10Pct',
                'order_id' => 'order_OnArrival10Pct',
                'status' => 'captured',
                'method' => 'upi',
            ], 200),
        ]);

        $this->actingAs($customer);

        $this->get(route('customer.bookings.checkout.payment', $booking))
            ->assertOk()
            ->assertSee('90% at Turf + 10% Deposit Online');

        // Attempting 0% cash on arrival without completing 10% deposit must fail and keep hold unconfirmed
        $this->post(route('customer.bookings.checkout.payment.complete', $booking), [
            'payment_option' => 'offline_turf',
            'payment_method' => 'offline_cash',
        ])->assertSessionHasErrors('payment');
        $this->assertSame('held', $booking->fresh()->status);

        // Creating Razorpay order for offline_turf charges exactly 10% token deposit
        $this->postJson(route('customer.bookings.checkout.razorpay-order', $booking), [
            'payment_option' => 'offline_turf',
            'payment_method' => 'razorpay_upi',
        ])->assertOk()
            ->assertJsonPath('order_id', 'order_OnArrival10Pct')
            ->assertJsonPath('amount_paise', (int) round($expectedDeposit * 100));

        $validSig = hash_hmac('sha256', 'order_OnArrival10Pct|pay_OnArrival10Pct', 'whZZ4gBvsnQ5dw9BZq0pfPTt');

        $this->post(route('customer.bookings.checkout.payment.complete', $booking), [
            'payment_option' => 'offline_turf',
            'payment_method' => 'razorpay_upi',
            'razorpay_order_id' => 'order_OnArrival10Pct',
            'razorpay_payment_id' => 'pay_OnArrival10Pct',
            'razorpay_signature' => $validSig,
        ])->assertRedirect(route('customer.bookings.confirmation', $booking));

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('partially_paid', $booking->payment_status);
        $this->assertSame('offline_turf', $booking->payment_option);
        $this->assertEquals($expectedDeposit, (float) $booking->paid_amount);
        $this->assertEquals($expectedBalance, (float) $booking->balance_amount);
    }
}
