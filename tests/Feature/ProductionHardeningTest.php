<?php

namespace Tests\Feature;

use App\Mail\BookingLifecycleMail;
use App\Mail\RegistrationOtpMail;
use App\Mail\SubscriptionLifecycleMail;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\BookingRefund;
use App\Models\CommunicationLog;
use App\Models\Owner;
use App\Models\OwnerCommunicationSetting;
use App\Models\PaymentGatewaySetting;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Turf;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\Booking\BookingService;
use App\Services\PaymentService;
use App\Services\WhatsappService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        PaymentGatewaySetting::where('provider', 'razorpay')->firstOrFail()->update([
            'key_id' => 'rzp_test_U8FUzygf9YLjfK',
            'key_secret' => 'whZZ4gBvsnQ5dw9BZq0pfPTt',
            'webhook_secret' => 'whsec_test_turfsaas_12345',
            'mode' => 'test',
            'is_active' => true,
        ]);
    }

    public function test_expired_hold_recovers_if_slots_still_free_and_auto_refunds_if_taken(): void
    {
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $otherCustomer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $turf->update(['auto_confirm' => true]);

        $bookingService = app(BookingService::class);
        $date = Carbon::parse('next wednesday')->startOfDay();
        $slotA = $date->copy()->setTime(14, 0)->format('Y-m-d H:i');
        $slotB = $date->copy()->setTime(15, 0)->format('Y-m-d H:i');

        // Case 1: Hold expired during slow UPI capture, slots STILL FREE -> confirms booking instead of dropping customer money
        $bookingA = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slotA],
            'player_count' => 8,
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::sequence()
                ->push(['id' => 'order_LateRecover01', 'amount' => 100000, 'currency' => 'INR'], 200)
                ->push(['id' => 'order_LateRefund02', 'amount' => 100000, 'currency' => 'INR'], 200),
            'https://api.razorpay.com/v1/payments/pay_LateRecover01' => Http::response([
                'id' => 'pay_LateRecover01',
                'status' => 'captured',
                'method' => 'upi',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_LateRefund02/refund' => Http::response([
                'id' => 'rfnd_AutoLate002',
                'status' => 'processed',
            ], 200),
        ]);

        $bookingService->prepareRazorpayBookingOrder($bookingA, 'online_full', 'razorpay_upi');
        $bookingA->update(['hold_expires_at' => now()->subMinutes(2)]);

        $sigA = hash_hmac('sha256', 'order_LateRecover01|pay_LateRecover01', 'whZZ4gBvsnQ5dw9BZq0pfPTt');
        $confirmedA = $bookingService->finalizeBookingPayment($bookingA, 'online_full', 'razorpay_upi', 'order_LateRecover01', 'pay_LateRecover01', $sigA);
        $this->assertSame('confirmed', $confirmedA->status);
        $this->assertSame('paid', $confirmedA->payment_status);

        // Case 2: Hold expired, another player booked the slot -> verified payment triggers automatic Razorpay refund
        $bookingB = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slotB],
            'player_count' => 8,
        ]);
        $payB = $bookingService->prepareRazorpayBookingOrder($bookingB, 'online_full', 'razorpay_upi');

        // Simulate hold expiring & releasing, then rival booking taking the slot cleanly
        $bookingB->update(['status' => 'expired', 'hold_expires_at' => now()->subMinutes(10)]);
        $bookingB->slots()->update(['status' => 'released', 'lock_key' => null]);

        $bookingService->createManualBooking($turf->owner, [
            'turf_id' => $turf->id,
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slotB],
            'customer_name' => $otherCustomer->name,
            'customer_phone' => '9898001122',
            'player_count' => 8,
            'manual_payment_status' => 'paid_offline',
            'manual_payment_method' => 'offline_cash',
        ]);

        $sigB = hash_hmac('sha256', 'order_LateRefund02|pay_LateRefund02', 'whZZ4gBvsnQ5dw9BZq0pfPTt');
        try {
            $bookingService->finalizeBookingPayment($bookingB, 'online_full', 'razorpay_upi', 'order_LateRefund02', 'pay_LateRefund02', $sigB);
            $this->fail('Expected ValidationException informing customer of automatic refund.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('automatic Razorpay refund', implode(' ', $e->errors()['payment'] ?? []));
        }

        $this->assertDatabaseHas('booking_refunds', [
            'booking_id' => $bookingB->id,
            'gateway_payment_id' => 'pay_LateRefund02',
            'gateway_refund_id' => 'rfnd_AutoLate002',
            'status' => 'processed',
        ]);
    }

    public function test_cancellation_executes_gateway_refund_and_stores_refund_ledger(): void
    {
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $bookingService = app(BookingService::class);
        $date = Carbon::parse('next thursday')->startOfDay();
        $slot = $date->copy()->setTime(16, 0)->format('Y-m-d H:i');

        $booking = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slot],
            'player_count' => 10,
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_RefundCancel01', 'amount' => (int) ($booking->total_amount * 100), 'currency' => 'INR'], 200),
            'https://api.razorpay.com/v1/payments/pay_RefundCancel01' => Http::response(['id' => 'pay_RefundCancel01', 'status' => 'captured', 'method' => 'upi'], 200),
            'https://api.razorpay.com/v1/payments/pay_RefundCancel01/refund' => Http::response(['id' => 'rfnd_CancelReal01', 'status' => 'processed'], 200),
        ]);

        $bookingService->prepareRazorpayBookingOrder($booking, 'online_full', 'razorpay_upi');
        $sig = hash_hmac('sha256', 'order_RefundCancel01|pay_RefundCancel01', 'whZZ4gBvsnQ5dw9BZq0pfPTt');
        $confirmed = $bookingService->finalizeBookingPayment($booking, 'online_full', 'razorpay_upi', 'order_RefundCancel01', 'pay_RefundCancel01', $sig);

        $cancelled = $bookingService->cancelBooking($confirmed, 'Plans changed');

        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame('refunded', $cancelled->payment_status);
        $this->assertDatabaseHas('booking_refunds', [
            'booking_id' => $booking->id,
            'gateway_refund_id' => 'rfnd_CancelReal01',
            'status' => 'processed',
        ]);
    }

    public function test_webhook_deduplicates_events_ignores_authenticated_without_payment_and_cancels_old_sub_on_upgrade(): void
    {
        $ownerUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $owner = $ownerUser->owner;
        $proPlan = Plan::where('slug', 'pro-scale')->firstOrFail();

        // Give owner an active auto-renewing Razorpay subscription first
        $oldSub = $owner->activeSubscription();
        $oldSub->update([
            'auto_renew' => true,
            'razorpay_subscription_id' => 'sub_OldAuto001',
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/plans' => Http::response(['id' => 'plan_UpgradeNew01'], 200),
            'https://api.razorpay.com/v1/subscriptions' => Http::response(['id' => 'sub_NewAuto002', 'status' => 'created'], 200),
            'https://api.razorpay.com/v1/payments/pay_NewUpgrade02' => Http::response(['id' => 'pay_NewUpgrade02', 'status' => 'captured', 'method' => 'upi'], 200),
            'https://api.razorpay.com/v1/subscriptions/sub_OldAuto001/cancel' => Http::response(['id' => 'sub_OldAuto001', 'status' => 'cancelled'], 200),
        ]);

        $this->actingAs($ownerUser);
        $res = $this->postJson(route('owner.subscription.create-order'), [
            'plan_id' => $proPlan->id,
            'billing_cycle' => 'monthly',
            'auto_renew' => true,
        ])->assertOk();

        $sig = hash_hmac('sha256', 'pay_NewUpgrade02|sub_NewAuto002', 'whZZ4gBvsnQ5dw9BZq0pfPTt');
        $this->postJson(route('owner.subscription.verify'), [
            'payment_id' => $res->json('payment_id'),
            'razorpay_subscription_id' => 'sub_NewAuto002',
            'razorpay_payment_id' => 'pay_NewUpgrade02',
            'razorpay_signature' => $sig,
        ])->assertOk();

        // Old subscription MUST have been cancelled remotely on Razorpay API
        Http::assertSent(fn ($req) => str_contains($req->url(), '/v1/subscriptions/sub_OldAuto001/cancel'));

        // Sending subscription.authenticated without payment.entity.id must NOT create any fake paid row
        $authPayload = json_encode([
            'event' => 'subscription.authenticated',
            'payload' => ['subscription' => ['entity' => ['id' => 'sub_NewAuto002', 'current_end' => now()->addMonth()->timestamp]]],
        ]);
        $authSig = hash_hmac('sha256', $authPayload, 'whsec_test_turfsaas_12345');

        $countBefore = SubscriptionPayment::where('razorpay_subscription_id', 'sub_NewAuto002')->count();
        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $authSig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_auth_only_1',
        ], $authPayload)->assertOk();
        $this->assertSame($countBefore, SubscriptionPayment::where('razorpay_subscription_id', 'sub_NewAuto002')->count());

        // Exact event ID replay is ignored immediately via webhook_events
        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $authSig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_auth_only_1',
        ], $authPayload)->assertOk()->assertJsonPath('duplicate', true);
    }

    public function test_subscription_expiry_active_check_and_scheduler_automation_work(): void
    {
        $ownerUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $owner = $ownerUser->owner;

        $sub = $owner->activeSubscription();
        $this->assertNotNull($sub);

        // Move ends_at to the past: activeSubscription() MUST immediately stop granting plan access even before cron runs
        $sub->update(['ends_at' => now()->subMinute()]);
        $this->assertNull($owner->fresh()->activeSubscription());

        // Scheduler expires the status cleanly
        $this->artisan('app:process-automation')->assertExitCode(0);
        $this->assertSame('expired', $sub->fresh()->status);
    }

    public function test_security_dates_bounds_hold_caps_overpayments_and_deferred_registration(): void
    {
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $ownerUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $turf->update(['max_advance_days' => 14]);

        // 1. Invalid ?date= returns clean 422 JSON instead of 500
        $this->getJson(route('turfs.availability', ['turf' => $turf->slug, 'date' => 'not-a-valid-date']))
            ->assertStatus(422);

        // 2. Booking beyond max_advance_days blocked server-side
        $bookingService = app(BookingService::class);
        $tooFar = now()->addDays(25)->startOfDay();
        try {
            $bookingService->createHoldBooking($turf, $customer, [
                'booking_date' => $tooFar->toDateString(),
                'slot_keys' => [$tooFar->copy()->setTime(10, 0)->format('Y-m-d H:i')],
            ]);
            $this->fail('Expected max_advance_days validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('booking_date', $e->errors());
        }

        // 3. Over-payment & payment on cancelled booking rejected
        $booking = Booking::where('status', 'confirmed')->firstOrFail();
        $booking->update(['balance_amount' => 200]);
        try {
            $bookingService->recordOfflineBalancePayment($booking, 500, 'offline_cash');
            $this->fail('Expected overpayment rejection');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        // 4. Customer hold limit (max 3 active holds)
        $baseDay = Carbon::parse('next friday')->startOfDay();
        foreach ([9, 10, 11] as $hr) {
            $bookingService->createHoldBooking($turf, $customer, [
                'booking_date' => $baseDay->toDateString(),
                'slot_keys' => [$baseDay->copy()->setTime($hr, 0)->format('Y-m-d H:i')],
            ]);
        }
        try {
            $bookingService->createHoldBooking($turf, $customer, [
                'booking_date' => $baseDay->toDateString(),
                'slot_keys' => [$baseDay->copy()->setTime(12, 0)->format('Y-m-d H:i')],
            ]);
            $this->fail('Expected 3-hold limit rejection');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('slot_keys', $e->errors());
        }

        // 5. Registration rejects inactive plans & creates NO Razorpay order before OTP verification
        Mail::fake();
        $inactivePlan = Plan::where('slug', 'starter-base')->firstOrFail();
        $inactivePlan->update(['is_active' => false]);

        $this->post('/register', [
            'account_type' => 'owner',
            'business_name' => 'Blocked Plan Arena',
            'plan_id' => $inactivePlan->id,
            'name' => 'Bot Test',
            'email' => 'bot@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('plan_id');

        $activePlan = Plan::where('is_active', true)->firstOrFail();
        $this->post('/register', [
            'account_type' => 'owner',
            'business_name' => 'Deferred Order Turf',
            'plan_id' => $activePlan->id,
            'name' => 'Real Owner',
            'email' => 'realowner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('otp.verify.show'));

        // Unverified signup must NOT have created a Razorpay order/payment row yet
        $realUser = User::where('email', 'realowner@example.com')->firstOrFail();
        $this->assertDatabaseMissing('subscription_payments', ['owner_id' => $realUser->owner->id]);

        // 6. WhatsApp Cloud API logs honest failure if unconfigured (no fake 'delivered')
        $this->actingAs($this->proOwnerUser())->post(route('owner.communications.test-whatsapp'), ['test_phone' => '9820055443'])
            ->assertRedirect();
        $this->assertDatabaseHas('communication_logs', [
            'channel' => 'whatsapp',
            'status' => 'failed',
        ]);
    }

    public function test_production_mode_fails_closed_when_demo_razorpay_keys_are_present(): void
    {
        PaymentGatewaySetting::where('provider', 'razorpay')->firstOrFail()->update([
            'key_id' => 'rzp_test_demo_saimantech',
            'key_secret' => 'demo_secret',
        ]);

        $this->app->detectEnvironment(fn () => 'production');
        $service = app(PaymentService::class);

        $this->assertFalse($service->allowDemoSandboxFallback());

        $this->expectException(ValidationException::class);
        $service->createOrder(499.0, 'PROD-TEST-01');
    }

    public function test_payment_failed_keeps_pending_so_retry_on_same_order_confirms_instead_of_refunding(): void
    {
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $bookingService = app(BookingService::class);

        $targetDate = Carbon::parse('next thursday')->startOfDay();
        $booking = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $targetDate->toDateString(),
            'slot_keys' => [$targetDate->copy()->setTime(16, 0)->format('Y-m-d H:i')],
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_RetryFlow01', 'status' => 'created'], 200),
            'https://api.razorpay.com/v1/payments/*/refund' => Http::response(['id' => 'rfnd_ShouldNotTrigger', 'status' => 'processed'], 200),
        ]);

        $order = $bookingService->prepareRazorpayBookingOrder($booking, 'full_online', 'razorpay_upi');
        $bookingPayment = BookingPayment::where('gateway_order_id', $order['order_id'])->firstOrFail();
        $expectedPaise = (int) round((float) $bookingPayment->amount * 100);

        // 1. First attempt fails via UPI -> payment.failed webhook keeps status='pending'
        $failPayload = json_encode([
            'event' => 'payment.failed',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_UpiFail01',
                        'order_id' => 'order_RetryFlow01',
                        'method' => 'upi',
                        'error_description' => 'UPI PIN timeout',
                    ],
                ],
            ],
        ]);
        $failSig = hash_hmac('sha256', $failPayload, 'whsec_test_turfsaas_12345');

        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $failSig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_upi_fail_01',
        ], $failPayload)->assertOk();

        $bookingPayment->refresh();
        $this->assertSame('pending', $bookingPayment->status);
        $this->assertSame('UPI PIN timeout', $bookingPayment->failure_reason);

        // 2. Customer retries with Card on SAME Razorpay order and captures payment
        $capturePayload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_CardRetry01',
                        'order_id' => 'order_RetryFlow01',
                        'method' => 'card',
                        'amount' => $expectedPaise,
                    ],
                ],
            ],
        ]);
        $captureSig = hash_hmac('sha256', $capturePayload, 'whsec_test_turfsaas_12345');

        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $captureSig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_card_retry_01',
        ], $capturePayload)->assertOk();

        // Must confirm booking WITHOUT triggering a false refund
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('paid', $bookingPayment->fresh()->status);
        $this->assertSame(0, BookingRefund::where('booking_id', $booking->id)->count());
        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/refund'));

        // 3. Explicitly replaced checkout order STILL auto-refunds cleanly if captured later
        $replacedOrder = BookingPayment::create([
            'booking_id' => $booking->id,
            'owner_id' => $booking->owner_id,
            'user_id' => $customer->id,
            'payment_reference' => 'YT-PAY-REPL01',
            'amount' => (float) $booking->total_amount,
            'method' => 'razorpay_upi',
            'payment_kind' => 'full',
            'gateway_order_id' => 'order_Superseded01',
            'status' => 'failed',
            'failure_reason' => 'Replaced by new checkout attempt',
        ]);

        $latePayload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_LateReplaced01',
                        'order_id' => 'order_Superseded01',
                        'method' => 'upi',
                        'amount' => $expectedPaise,
                    ],
                ],
            ],
        ]);
        $lateSig = hash_hmac('sha256', $latePayload, 'whsec_test_turfsaas_12345');

        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $lateSig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_late_replaced_01',
        ], $latePayload)->assertOk();

        Http::assertSent(fn ($req) => str_contains($req->url(), '/v1/payments/pay_LateReplaced01/refund'));
        $this->assertDatabaseHas('booking_refunds', [
            'booking_payment_id' => $replacedOrder->id,
            'gateway_payment_id' => 'pay_LateReplaced01',
            'status' => 'processed',
        ]);
    }

    public function test_webhook_marks_failed_on_exception_and_allows_retry_until_processed(): void
    {
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $bookingService = app(BookingService::class);

        $targetDate = Carbon::parse('next tuesday')->startOfDay();
        $booking = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $targetDate->toDateString(),
            'slot_keys' => [$targetDate->copy()->setTime(15, 0)->format('Y-m-d H:i')],
        ]);

        $payment = BookingPayment::create([
            'booking_id' => $booking->id,
            'owner_id' => $booking->owner_id,
            'user_id' => $customer->id,
            'payment_reference' => 'YT-PAY-WHRETRY',
            'amount' => (float) $booking->total_amount,
            'method' => 'razorpay_card',
            'payment_kind' => 'full',
            'gateway_order_id' => 'order_WebhookRetry01',
            'status' => 'pending',
        ]);

        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_WebhookRetry01',
                        'order_id' => 'order_WebhookRetry01',
                        'method' => 'card',
                        'amount' => (int) round((float) $booking->total_amount * 100),
                    ],
                ],
            ],
        ]);
        $sig = hash_hmac('sha256', $payload, 'whsec_test_turfsaas_12345');

        // 1. Simulate transient unhandled exception inside booking handler
        $mock = \Mockery::mock(BookingService::class);
        $mock->shouldReceive('confirmPaidGatewayOrderFromWebhook')
            ->once()
            ->andThrow(new \RuntimeException('Transient DB outage'));
        $this->app->instance(BookingService::class, $mock);

        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_transient_01',
        ], $payload)->assertStatus(500);

        $this->assertDatabaseHas('webhook_events', [
            'event_id' => 'evt_transient_01',
            'status' => 'failed',
            'processed_at' => null,
        ]);

        // 2. Restore real service and replay exact Razorpay retry -> MUST NOT be skipped as duplicate
        $this->app->forgetInstance(BookingService::class);

        $retryRes = $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_transient_01',
        ], $payload)->assertOk();

        $this->assertFalse((bool) $retryRes->json('duplicate'));
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('paid', $payment->fresh()->status);

        $eventRow = WebhookEvent::where('event_id', 'evt_transient_01')->firstOrFail();
        $this->assertSame('processed', $eventRow->status);
        $this->assertNotNull($eventRow->processed_at);

        // 3. Subsequent replay after 'processed' is deduplicated
        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_transient_01',
        ], $payload)->assertOk()->assertJsonPath('duplicate', true);
    }

    public function test_double_cancellation_and_failed_refund_retry_work_safely(): void
    {
        $admin = User::where('email', 'admin@turfsaas.test')->firstOrFail();
        $ownerUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $bookingService = app(BookingService::class);

        // A. Double cancel must refund gateway only once and mark BookingPayment as 'refunded'
        $date = Carbon::parse('next monday')->startOfDay();
        $booking = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$date->copy()->setTime(11, 0)->format('Y-m-d H:i')],
        ]);

        $payment = BookingPayment::create([
            'booking_id' => $booking->id,
            'owner_id' => $booking->owner_id,
            'user_id' => $customer->id,
            'payment_reference' => 'YT-PAY-IDEM01',
            'amount' => (float) $booking->total_amount,
            'method' => 'razorpay_card',
            'payment_kind' => 'full',
            'gateway_order_id' => 'order_IdemCancel01',
            'gateway_payment_id' => 'pay_IdemCancel01',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $booking->update([
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'paid_amount' => (float) $booking->total_amount,
            'balance_amount' => 0,
            'hold_expires_at' => null,
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_IdemCancel01/refund' => Http::response(['id' => 'rfnd_Idem01', 'status' => 'processed'], 200),
            'https://api.razorpay.com/v1/payments/pay_RetryAdmin01/refund' => Http::response(['id' => 'rfnd_AdminRetry01', 'status' => 'processed'], 200),
            'https://api.razorpay.com/v1/payments/pay_CronRetry01/refund' => Http::response(['id' => 'rfnd_CronRetry01', 'status' => 'processed'], 200),
        ]);

        $bookingService->cancelBooking($booking, 'First cancel');
        $bookingService->cancelBooking($booking->fresh(), 'Double click cancel');
        $this->actingAs($ownerUser)->post(route('owner.bookings.cancel', $booking), ['reason' => 'Third click'])
            ->assertRedirect();

        Http::assertSentCount(1);
        $this->assertSame(1, BookingRefund::where('booking_id', $booking->id)->count());
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('refunded', $booking->fresh()->payment_status);

        // B. Failed refund appears in Admin Transactions UI and retries cleanly both via Admin & Cron
        $failedBooking = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$date->copy()->setTime(13, 0)->format('Y-m-d H:i')],
        ]);
        $failedPay = BookingPayment::create([
            'booking_id' => $failedBooking->id,
            'owner_id' => $failedBooking->owner_id,
            'user_id' => $customer->id,
            'payment_reference' => 'YT-PAY-RETRY01',
            'amount' => (float) $failedBooking->total_amount,
            'method' => 'razorpay_upi',
            'payment_kind' => 'full',
            'gateway_payment_id' => 'pay_RetryAdmin01',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $failedBooking->update(['status' => 'cancelled', 'payment_status' => 'pending', 'cancelled_at' => now()]);
        $adminRefund = BookingRefund::create([
            'refund_reference' => 'RFND-FAIL-001',
            'booking_id' => $failedBooking->id,
            'booking_payment_id' => $failedPay->id,
            'owner_id' => $failedBooking->owner_id,
            'user_id' => $customer->id,
            'gateway_payment_id' => 'pay_RetryAdmin01',
            'amount' => (float) $failedBooking->total_amount,
            'status' => 'failed',
            'reason' => 'Initial gateway timeout',
            'meta' => ['retry_count' => 0, 'error' => 'Gateway 504'],
        ]);

        $this->actingAs($admin)->get(route('admin.transactions.index'))
            ->assertOk()
            ->assertSee('RFND-FAIL-001');

        $this->actingAs($admin)->post(route('admin.transactions.retry-refund', $adminRefund))
            ->assertRedirect();

        $adminRefund->refresh();
        $this->assertSame('processed', $adminRefund->status);
        $this->assertSame('rfnd_AdminRetry01', $adminRefund->gateway_refund_id);
        $this->assertSame('refunded', $failedPay->fresh()->status);
        $this->assertSame('refunded', $failedBooking->fresh()->payment_status);

        // Cron automation retries remaining failed refunds automatically
        $cronRefund = BookingRefund::create([
            'refund_reference' => 'RFND-CRON-002',
            'booking_id' => $failedBooking->id,
            'booking_payment_id' => $failedPay->id,
            'owner_id' => $failedBooking->owner_id,
            'user_id' => $customer->id,
            'gateway_payment_id' => 'pay_CronRetry01',
            'amount' => 300,
            'status' => 'failed',
            'reason' => 'Cron auto retry test',
            'meta' => ['retry_count' => 1],
        ]);

        $this->artisan('app:process-automation')->assertExitCode(0);
        $cronRefund->refresh();
        $this->assertSame('processed', $cronRefund->status);
        $this->assertSame('rfnd_CronRetry01', $cronRefund->gateway_refund_id);
    }

    public function test_whatsapp_uses_approved_meta_templates_and_automation_uses_distinct_reminder_mailers(): void
    {
        $proUser = $this->proOwnerUser();
        $proOwner = $proUser->owner;

        OwnerCommunicationSetting::updateOrCreate(
            ['owner_id' => $proOwner->id],
            [
                'whatsapp_enabled' => true,
                'whatsapp_phone_number_id' => '1234567890',
                'whatsapp_access_token' => 'wa_live_token_test',
            ]
        );

        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.HBgLMTE1']]], 200),
        ]);

        $this->actingAs($proUser)
            ->post(route('owner.communications.test-whatsapp'), ['test_phone' => '9820055443'])
            ->assertRedirect();

        Http::assertSent(function ($req) {
            $body = $req->data();

            return str_contains($req->url(), 'graph.facebook.com/v20.0/1234567890/messages')
                && ($body['type'] ?? null) === 'template'
                && ($body['template']['name'] ?? null) === 'hello_world';
        });

        app(WhatsappService::class)->sendApprovedTemplate($proOwner, '9820055443', 'booking_confirmed', [
            'Rohan', 'YT-2026-9999', 'Pro Turf',
        ]);

        Http::assertSent(function ($req) {
            $body = $req->data();

            return ($body['type'] ?? null) === 'template'
                && ($body['template']['name'] ?? null) === 'booking_confirmed'
                && ($body['template']['components'][0]['parameters'][1]['text'] ?? null) === 'YT-2026-9999';
        });

        $this->assertDatabaseHas('communication_logs', [
            'owner_id' => $proOwner->id,
            'channel' => 'whatsapp',
            'template_name' => 'booking_confirmed',
            'status' => 'sent',
        ]);

        // Test distinct 'expiring_soon' and 'match_reminder' email templates during automation run
        Mail::fake();
        $proSub = $proOwner->activeSubscription();
        $proSub->update([
            'ends_at' => now()->addDay(),
            'expiry_reminder_sent_at' => null,
        ]);

        $booking = Booking::where('status', 'confirmed')->firstOrFail();
        $booking->update([
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
            'reminder_sent_at' => null,
        ]);

        $this->artisan('app:process-automation')->assertExitCode(0);

        Mail::assertSent(SubscriptionLifecycleMail::class, fn ($m) => $m->eventType === 'expiring_soon');
        Mail::assertSent(BookingLifecycleMail::class, fn ($m) => $m->eventType === 'match_reminder');
        $this->assertNotNull($proSub->fresh()->expiry_reminder_sent_at);
        $this->assertNotNull($booking->fresh()->reminder_sent_at);
    }

    public function test_expired_owner_lockdown_zero_deposit_cap_stale_sub_webhook_and_prod_test_order_block(): void
    {
        $ownerUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $owner = $ownerUser->owner;
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();

        // 1. Expired owner subscription blocks owner dashboard AND hides turf from public /turfs & booking
        $sub = $owner->activeSubscription();
        $sub->update(['ends_at' => now()->subMinute()]);

        $this->actingAs($ownerUser)->get(route('owner.dashboard'))
            ->assertRedirect(route('owner.subscription.index'));
        $this->actingAs($ownerUser)->get(route('owner.subscription.index'))->assertOk();

        // Guest & customer cannot discover, view, or book expired owner's turf
        auth()->logout();
        $this->get(route('turfs.index'))->assertOk()->assertDontSee('GreenField Sports Arena');
        $this->get(route('turfs.show', $turf->slug))->assertStatus(404);
        $this->actingAs($customer)->get(route('turfs.show', $turf->slug))->assertStatus(404);
        $this->actingAs($customer)->get(route('turfs.book', $turf->slug))->assertStatus(404);

        // Restore active subscription for next checks on same turf
        $sub->update(['ends_at' => now()->addMonth(), 'status' => 'active']);

        // 2. 0%-deposit pay-at-turf online pending bookings count toward the 3-reservation cap
        $turf->update([
            'online_payment_required' => false,
            'on_arrival_min_percent' => 0,
        ]);
        $bookingService = app(BookingService::class);
        $capDate = Carbon::parse('next wednesday')->startOfDay();

        foreach ([7, 8, 9] as $hr) {
            $slotKey = $capDate->copy()->setTime($hr, 0)->format('Y-m-d H:i');
            $b = $bookingService->createHoldBooking($turf, $customer, [
                'booking_date' => $capDate->toDateString(),
                'slot_keys' => [$slotKey],
            ]);
            $bookingService->finalizeBookingPayment($b, 'offline_turf', 'offline_cash');
        }

        try {
            $bookingService->createHoldBooking($turf, $customer, [
                'booking_date' => $capDate->toDateString(),
                'slot_keys' => [$capDate->copy()->setTime(10, 0)->format('Y-m-d H:i')],
            ]);
            $this->fail('Expected 3-reservation cap across 0%-deposit unpaid pending bookings');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('slot_keys', $e->errors());
        }

        // 3. Stale cancelled Razorpay subscription.charged webhook must NOT reactivate cancelled local subscription
        $staleSub = Subscription::create([
            'owner_id' => $owner->id,
            'plan_id' => Plan::where('slug', 'starter-base')->firstOrFail()->id,
            'billing_cycle' => 'monthly',
            'amount' => 499,
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->subMonth(),
            'status' => 'cancelled',
            'auto_renew' => false,
            'cancelled_at' => now()->subWeek(),
            'razorpay_subscription_id' => 'sub_StaleOld99',
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/subscriptions/sub_StaleOld99/cancel' => Http::response(['id' => 'sub_StaleOld99', 'status' => 'cancelled'], 200),
            'https://api.razorpay.com/v1/payments/pay_StaleCharge99/refund' => Http::response(['id' => 'rfnd_StaleSub99', 'status' => 'processed'], 200),
        ]);

        $stalePayload = json_encode([
            'event' => 'subscription.charged',
            'payload' => [
                'subscription' => ['entity' => ['id' => 'sub_StaleOld99', 'current_end' => now()->addMonth()->timestamp]],
                'payment' => ['entity' => ['id' => 'pay_StaleCharge99', 'amount' => 49900, 'method' => 'card']],
            ],
        ]);
        $staleSig = hash_hmac('sha256', $stalePayload, 'whsec_test_turfsaas_12345');

        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $staleSig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_stale_sub_99',
        ], $stalePayload)->assertOk();

        $this->assertSame('cancelled', $staleSub->fresh()->status);
        $this->assertDatabaseMissing('subscription_payments', ['razorpay_payment_id' => 'pay_StaleCharge99']);
        Http::assertSent(fn ($req) => str_contains($req->url(), '/v1/subscriptions/sub_StaleOld99/cancel'));
        Http::assertSent(fn ($req) => str_contains($req->url(), '/v1/payments/pay_StaleCharge99/refund'));

        // 4. RegistrationPaymentController blocks order_test_ / sub_test_ records in production
        $pendingOwnerUser = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $pendingOwner = Owner::create([
            'user_id' => $pendingOwnerUser->id,
            'business_name' => 'Legacy Seed Sandbox Turf',
            'slug' => 'legacy-seed-sandbox-turf',
            'status' => 'pending_payment',
        ]);
        $plan = Plan::where('slug', 'starter-base')->firstOrFail();
        $legacyPayment = SubscriptionPayment::create([
            'owner_id' => $pendingOwner->id,
            'plan_id' => $plan->id,
            'invoice_number' => 'INV-LEG-001',
            'billing_cycle' => 'monthly',
            'amount' => $plan->monthly_price,
            'tax_amount' => 0,
            'total_amount' => $plan->monthly_price,
            'currency' => 'INR',
            'payment_method' => 'razorpay',
            'razorpay_order_id' => 'order_test_LegacySeed01',
            'status' => 'pending',
        ]);

        $this->app->detectEnvironment(fn () => 'production');
        $this->actingAs($pendingOwnerUser)
            ->withSession(['_token' => 'prod-csrf-token'])
            ->post(route('owner.registration.pay'), [
                '_token' => 'prod-csrf-token',
                'payment_id' => $legacyPayment->id,
                'payment_method' => 'razorpay_upi',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Sandbox test payments are disabled in production.');

        $this->assertSame('pending', $legacyPayment->fresh()->status);
        $this->assertSame('pending_payment', $pendingOwner->fresh()->status);
    }

    private function proOwnerUser(): User
    {
        return User::where('email', 'pro@turfsaas.test')->firstOrFail();
    }
}
