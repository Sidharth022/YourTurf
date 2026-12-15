<?php

namespace Tests\Feature;

use App\Mail\BookingLifecycleMail;
use App\Mail\SubscriptionLifecycleMail;
use App\Models\PaymentGatewaySetting;
use App\Models\Plan;
use App\Models\Subscription;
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

class RazorpayAutoRenewalAndMailTest extends TestCase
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

    public function test_admin_can_sync_plan_to_razorpay_and_price_change_clears_cached_ids(): void
    {
        $admin = User::where('email', 'admin@turfsaas.test')->firstOrFail();
        $proPlan = Plan::where('slug', 'pro-scale')->firstOrFail();

        Http::fake([
            'https://api.razorpay.com/v1/plans' => Http::sequence()
                ->push(['id' => 'plan_ProMonthly01', 'period' => 'monthly'], 200)
                ->push(['id' => 'plan_ProYearly01', 'period' => 'yearly'], 200)
                ->push(['id' => 'plan_ProMonthly02', 'period' => 'monthly'], 200)
                ->push(['id' => 'plan_ProYearly02', 'period' => 'yearly'], 200),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.plans.sync-razorpay', $proPlan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $proPlan->refresh();
        $this->assertSame('plan_ProMonthly01', $proPlan->razorpay_monthly_plan_id);
        $this->assertSame('plan_ProYearly01', $proPlan->razorpay_yearly_plan_id);
        $this->assertNotNull($proPlan->razorpay_synced_at);

        // Changing plan price resets and re-syncs Razorpay plan IDs automatically
        $this->actingAs($admin)
            ->put(route('admin.plans.update', $proPlan), [
                'name' => $proPlan->name,
                'slug' => $proPlan->slug,
                'tagline' => $proPlan->tagline,
                'description' => $proPlan->description,
                'base_registration_price' => 499,
                'services_addon_price' => 500,
                'analytics_leads_addon_price' => 1200,
                'monthly_price' => 2199,
                'yearly_price' => 21990,
                'trial_days' => 0,
                'max_turfs' => -1,
                'max_grounds' => -1,
                'max_staff' => -1,
                'max_services' => -1,
                'services_enabled' => '1',
                'analytics_enabled' => '1',
                'leads_enabled' => '1',
            ])
            ->assertRedirect(route('admin.plans.index'));

        $proPlan->refresh();
        $this->assertSame('plan_ProMonthly02', $proPlan->razorpay_monthly_plan_id);
        $this->assertSame('plan_ProYearly02', $proPlan->razorpay_yearly_plan_id);
    }

    public function test_owner_auto_renew_subscription_lifecycle_webhook_renewal_cancel_and_mails(): void
    {
        Mail::fake();

        $ownerUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $proPlan = Plan::where('slug', 'pro-scale')->firstOrFail();

        Http::fake([
            'https://api.razorpay.com/v1/plans' => Http::response([
                'id' => 'plan_AutoProMth01',
                'entity' => 'plan',
            ], 200),
            'https://api.razorpay.com/v1/subscriptions' => Http::response([
                'id' => 'sub_AutoLive001',
                'entity' => 'subscription',
                'plan_id' => 'plan_AutoProMth01',
                'status' => 'created',
                'short_url' => 'https://rzp.io/i/sub_AutoLive001',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_SubCycle1' => Http::response([
                'id' => 'pay_SubCycle1',
                'status' => 'captured',
                'method' => 'upi',
            ], 200),
            'https://api.razorpay.com/v1/subscriptions/sub_AutoLive001/cancel' => Http::response([
                'id' => 'sub_AutoLive001',
                'status' => 'active',
                'cancel_at_cycle_end' => true,
            ], 200),
        ]);

        $this->actingAs($ownerUser);

        // 1. Start auto-renew subscription checkout
        $createRes = $this->postJson(route('owner.subscription.create-order'), [
            'plan_id' => $proPlan->id,
            'billing_cycle' => 'monthly',
            'auto_renew' => true,
        ])->assertOk()
            ->assertJsonPath('mode', 'subscription')
            ->assertJsonPath('subscription_id', 'sub_AutoLive001');

        $paymentId = $createRes->json('payment_id');

        // Razorpay Subscriptions verify signature format: payment_id|subscription_id
        $badSig = hash_hmac('sha256', 'sub_AutoLive001|pay_SubCycle1', 'whZZ4gBvsnQ5dw9BZq0pfPTt');
        $this->postJson(route('owner.subscription.verify'), [
            'payment_id' => $paymentId,
            'razorpay_subscription_id' => 'sub_AutoLive001',
            'razorpay_payment_id' => 'pay_SubCycle1',
            'razorpay_signature' => $badSig,
        ])->assertStatus(422);

        $validSig = hash_hmac('sha256', 'pay_SubCycle1|sub_AutoLive001', 'whZZ4gBvsnQ5dw9BZq0pfPTt');
        $this->postJson(route('owner.subscription.verify'), [
            'payment_id' => $paymentId,
            'razorpay_subscription_id' => 'sub_AutoLive001',
            'razorpay_payment_id' => 'pay_SubCycle1',
            'razorpay_signature' => $validSig,
        ])->assertOk()->assertJsonPath('ok', true);

        $activeSub = $ownerUser->owner->fresh()->activeSubscription();
        $this->assertTrue($activeSub->auto_renew);
        $this->assertSame('sub_AutoLive001', $activeSub->razorpay_subscription_id);
        $this->assertNotNull($activeSub->next_billing_at);

        Mail::assertSent(SubscriptionLifecycleMail::class, function (SubscriptionLifecycleMail $mail) use ($ownerUser) {
            return $mail->eventType === 'upgraded' && $mail->hasTo($ownerUser->email);
        });

        // 2. Simulate Month 2 automatic Razorpay `subscription.charged` webhook
        $nextCycleEnd = now()->addMonths(2)->timestamp;
        $chargedPayload = json_encode([
            'event' => 'subscription.charged',
            'payload' => [
                'subscription' => [
                    'entity' => [
                        'id' => 'sub_AutoLive001',
                        'status' => 'active',
                        'current_end' => $nextCycleEnd,
                    ],
                ],
                'payment' => [
                    'entity' => [
                        'id' => 'pay_SubCycle2Auto',
                        'invoice_id' => 'inv_RzpCycle2',
                        'amount' => 199900,
                        'method' => 'upi',
                    ],
                ],
            ],
        ]);
        $whSig = hash_hmac('sha256', $chargedPayload, 'whsec_test_turfsaas_12345');

        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $whSig,
        ], $chargedPayload)->assertOk();

        // Delivering duplicate webhook must not double-bill
        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $whSig,
        ], $chargedPayload)->assertOk();

        $this->assertSame(1, SubscriptionPayment::where('razorpay_payment_id', 'pay_SubCycle2Auto')->count());
        $this->assertDatabaseHas('subscription_payments', [
            'razorpay_subscription_id' => 'sub_AutoLive001',
            'razorpay_payment_id' => 'pay_SubCycle2Auto',
            'payment_type' => 'renewal',
            'status' => 'paid',
            'total_amount' => 1999.00,
        ]);

        Mail::assertSent(SubscriptionLifecycleMail::class, function (SubscriptionLifecycleMail $mail) use ($ownerUser) {
            return $mail->eventType === 'renewed'
                && $mail->payment?->razorpay_payment_id === 'pay_SubCycle2Auto'
                && $mail->hasTo($ownerUser->email);
        });

        // 3. Owner turns off auto-renewal (stays active until cycle end, sends confirmation email)
        $this->actingAs($ownerUser)
            ->post(route('owner.subscription.cancel-autorenew', $activeSub))
            ->assertRedirect();

        $activeSub->refresh();
        $this->assertFalse($activeSub->auto_renew);
        $this->assertSame('active', $activeSub->status);
        $this->assertNotNull($activeSub->cancelled_at);

        Mail::assertSent(SubscriptionLifecycleMail::class, function (SubscriptionLifecycleMail $mail) {
            return $mail->eventType === 'autorenew_cancelled';
        });
    }

    public function test_subscription_halted_webhook_and_booking_emails_are_dispatched(): void
    {
        Mail::fake();

        $ownerUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $proPlan = Plan::where('slug', 'pro-scale')->firstOrFail();

        $sub = Subscription::create([
            'owner_id' => $ownerUser->owner->id,
            'plan_id' => $proPlan->id,
            'razorpay_subscription_id' => 'sub_HaltTest001',
            'billing_cycle' => 'monthly',
            'auto_renew' => true,
            'status' => 'active',
            'amount_paid' => 1999,
            'starts_at' => now()->subMonth(),
            'ends_at' => now(),
        ]);

        $haltedPayload = json_encode([
            'event' => 'subscription.halted',
            'payload' => [
                'subscription' => [
                    'entity' => [
                        'id' => 'sub_HaltTest001',
                        'status' => 'halted',
                    ],
                ],
                'payment' => [
                    'entity' => [
                        'error_description' => 'UPI AutoPay mandate balance insufficient',
                    ],
                ],
            ],
        ]);
        $whSig = hash_hmac('sha256', $haltedPayload, 'whsec_test_turfsaas_12345');

        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $whSig,
        ], $haltedPayload)->assertOk();

        Mail::assertSent(SubscriptionLifecycleMail::class, function (SubscriptionLifecycleMail $mail) use ($ownerUser, $sub) {
            return $mail->eventType === 'payment_failed'
                && (int) $mail->subscription->id === (int) $sub->id
                && $mail->hasTo($ownerUser->email);
        });

        // Booking confirmation + cancellation emails
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $turf->update(['on_arrival_min_percent' => 0, 'offline_payment_enabled' => true]);

        $bookingService = app(BookingService::class);
        $date = Carbon::parse('next tuesday')->startOfDay();
        $slotKey = $date->copy()->setTime(11, 0)->format('Y-m-d H:i');

        $booking = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slotKey],
            'player_count' => 8,
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_BookMailTest01',
                'entity' => 'order',
                'amount' => (int) round((float) $booking->total_amount * 100),
                'currency' => 'INR',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_BookMailTest01' => Http::response([
                'id' => 'pay_BookMailTest01',
                'order_id' => 'order_BookMailTest01',
                'status' => 'captured',
                'method' => 'upi',
            ], 200),
        ]);

        $bookingService->prepareRazorpayBookingOrder($booking, 'online_full', 'razorpay_upi');
        $bookSig = hash_hmac('sha256', 'order_BookMailTest01|pay_BookMailTest01', 'whZZ4gBvsnQ5dw9BZq0pfPTt');

        $finalized = $bookingService->finalizeBookingPayment(
            $booking,
            'online_full',
            'razorpay_upi',
            'order_BookMailTest01',
            'pay_BookMailTest01',
            $bookSig
        );
        Mail::assertSent(BookingLifecycleMail::class, function (BookingLifecycleMail $mail) use ($customer, $finalized) {
            return $mail->eventType === 'confirmed'
                && (int) $mail->booking->id === (int) $finalized->id
                && $mail->hasTo($customer->email);
        });

        $bookingService->cancelBooking($finalized, 'Rain delay');
        Mail::assertSent(BookingLifecycleMail::class, function (BookingLifecycleMail $mail) use ($customer, $finalized) {
            return $mail->eventType === 'cancelled'
                && (int) $mail->booking->id === (int) $finalized->id
                && $mail->hasTo($customer->email);
        });
    }
}
