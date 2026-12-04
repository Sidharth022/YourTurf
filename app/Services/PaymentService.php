<?php

namespace App\Services;

use App\Models\Owner;
use App\Models\PaymentGatewaySetting;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Retrieve the single platform Payment Gateway configuration (Razorpay).
     */
    public function getGateway(): PaymentGatewaySetting
    {
        return PaymentGatewaySetting::firstOrCreate(
            ['provider' => 'razorpay'],
            [
                'display_name' => 'Razorpay',
                'mode' => 'test',
                'is_active' => true,
            ]
        );
    }

    /**
     * Create a Razorpay order if live/test credentials are configured, or generate a local sandbox order ID.
     *
     * @return array{order_id: string, key_id: ?string, is_sandbox: bool, mode: string}
     */
    public function createOrder(float $amountInInr, string $receipt, array $notes = []): array
    {
        $gateway = $this->getGateway();
        $amountPaise = (int) round($amountInInr * 100);

        if (! empty($gateway->key_id) && ! empty($gateway->key_secret) && ! str_starts_with($gateway->key_id, 'rzp_demo')) {
            try {
                $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)
                    ->timeout(10)
                    ->post('https://api.razorpay.com/v1/orders', [
                        'amount' => $amountPaise,
                        'currency' => 'INR',
                        'receipt' => $receipt,
                        'notes' => $notes,
                    ]);

                if ($response->successful() && $response->json('id')) {
                    return [
                        'order_id' => $response->json('id'),
                        'key_id' => $gateway->key_id,
                        'is_sandbox' => false,
                        'mode' => $gateway->mode,
                    ];
                }
            } catch (\Throwable) {
                // Fall back gracefully to local test checkout when offline or without live keys.
            }
        }

        return [
            'order_id' => 'order_test_' . Str::upper(Str::random(10)),
            'key_id' => $gateway->key_id ?: 'rzp_test_demo_saimantech',
            'is_sandbox' => true,
            'mode' => $gateway->mode,
        ];
    }

    /**
     * Verify Razorpay HMAC-SHA256 payment signature.
     */
    public function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $gateway = $this->getGateway();
        if (empty($gateway->key_secret)) {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $gateway->key_secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Test connectivity against Razorpay API (or validate credentials in sandbox).
     *
     * @return array{ok: bool, message: string}
     */
    public function testGatewayConnection(PaymentGatewaySetting $gateway): array
    {
        if (empty($gateway->key_id) || empty($gateway->key_secret)) {
            return [
                'ok' => false,
                'message' => 'Please enter both Razorpay Key ID and Key Secret before testing.',
            ];
        }

        if (str_starts_with($gateway->key_id, 'rzp_test_demo')) {
            $gateway->update(['last_tested_at' => now()]);

            return [
                'ok' => true,
                'message' => 'Demo Test Mode active and ready. Replace with live Razorpay keys before production.',
            ];
        }

        try {
            $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)
                ->timeout(8)
                ->get('https://api.razorpay.com/v1/orders', ['count' => 1]);

            if ($response->successful()) {
                $gateway->update(['last_tested_at' => now()]);

                return [
                    'ok' => true,
                    'message' => 'Razorpay API connection verified successfully (' . strtoupper($gateway->mode) . ' mode).',
                ];
            }

            return [
                'ok' => false,
                'message' => 'Razorpay rejected credentials (HTTP ' . $response->status() . ').',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Could not reach Razorpay API: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Activate an Owner's registration/plan subscription and mark the payment as paid.
     */
    public function completeOwnerSubscriptionPayment(
        SubscriptionPayment $payment,
        string $method = 'razorpay_upi',
        ?string $gatewayPaymentId = null
    ): SubscriptionPayment {
        return DB::transaction(function () use ($payment, $method, $gatewayPaymentId): SubscriptionPayment {
            $subscription = $payment->subscription;
            $plan = $payment->plan;
            $owner = $payment->owner;

            $startsAt = now();
            $endsAt = $subscription && $subscription->billing_cycle === 'yearly'
                ? now()->addYear()
                : now()->addMonth();

            $payment->update([
                'razorpay_payment_id' => $gatewayPaymentId ?: ('pay_' . Str::upper(Str::random(12))),
                'transaction_id' => $payment->transaction_id ?: ('TXN-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6))),
                'payment_method' => $method,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            if ($subscription) {
                $subscription->update([
                    'status' => 'active',
                    'amount_paid' => $payment->total_amount,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                ]);
            }

            if ($owner && $owner->status === 'pending') {
                $owner->update(['status' => 'active']);
            }

            activity_log(
                'subscription.paid',
                sprintf(
                    'Owner %s completed ₹%s payment for plan %s (%s)',
                    $owner?->business_name ?? 'Owner',
                    number_format((float) $payment->total_amount, 2),
                    $plan?->name ?? 'Plan',
                    $payment->invoice_number
                ),
                $payment,
                $owner?->id
            );

            return $payment->fresh();
        });
    }

    /**
     * Create an initial pending subscription + invoice for a newly registered Turf Owner.
     */
    public function initiateOwnerRegistrationCheckout(Owner $owner, Plan $plan, string $billingCycle = 'monthly'): SubscriptionPayment
    {
        return DB::transaction(function () use ($owner, $plan, $billingCycle): SubscriptionPayment {
            $amount = $billingCycle === 'yearly' ? (float) $plan->yearly_price : (float) $plan->monthly_price;
            $gstRate = (bool) setting('gst_enabled', false) ? (float) setting('gst_percentage', 18) : 0.0;
            $gstAmount = round($amount * ($gstRate / 100), 2);
            $totalAmount = round($amount + $gstAmount, 2);

            $subscription = Subscription::create([
                'owner_id' => $owner->id,
                'plan_id' => $plan->id,
                'billing_cycle' => $billingCycle,
                'status' => 'pending_payment',
                'amount_paid' => 0,
                'notes' => 'Initial paid owner registration (' . $plan->name . ')',
            ]);

            $invoiceNumber = $this->nextInvoiceNumber();
            $order = $this->createOrder($totalAmount, $invoiceNumber, [
                'owner_id' => $owner->id,
                'plan' => $plan->slug,
            ]);

            return SubscriptionPayment::create([
                'owner_id' => $owner->id,
                'subscription_id' => $subscription->id,
                'plan_id' => $plan->id,
                'invoice_number' => $invoiceNumber,
                'razorpay_order_id' => $order['order_id'],
                'amount' => $amount,
                'gst_amount' => $gstAmount,
                'total_amount' => $totalAmount,
                'currency' => 'INR',
                'payment_method' => 'razorpay_' . $order['mode'],
                'payment_type' => 'registration',
                'status' => 'pending',
                'meta' => [
                    'base_registration_price' => (float) $plan->base_registration_price,
                    'services_addon_price' => (float) $plan->services_addon_price,
                    'analytics_leads_addon_price' => (float) $plan->analytics_leads_addon_price,
                ],
            ]);
        });
    }

    /**
     * Upgrade, switch, or renew an active Owner subscription inside the Owner Portal.
     */
    public function switchOrUpgradeOwnerSubscription(
        Owner $owner,
        Plan $plan,
        string $billingCycle = 'monthly',
        string $paymentMethod = 'razorpay_upi'
    ): SubscriptionPayment {
        return DB::transaction(function () use ($owner, $plan, $billingCycle, $paymentMethod): SubscriptionPayment {
            $currentSub = $owner->activeSubscription();
            $paymentType = ($currentSub && (int) $currentSub->plan_id === (int) $plan->id)
                ? 'renewal'
                : 'upgrade';

            $owner->subscriptions()
                ->whereIn('status', ['active', 'trialing', 'pending_payment'])
                ->update(['status' => 'cancelled']);

            $amount = $billingCycle === 'yearly' ? (float) $plan->yearly_price : (float) $plan->monthly_price;
            $gstRate = (bool) setting('gst_enabled', false) ? (float) setting('gst_percentage', 18) : 0.0;
            $gstAmount = round($amount * ($gstRate / 100), 2);
            $totalAmount = round($amount + $gstAmount, 2);

            $startsAt = now();
            $endsAt = $billingCycle === 'yearly' ? now()->addYear() : now()->addMonth();

            $subscription = Subscription::create([
                'owner_id' => $owner->id,
                'plan_id' => $plan->id,
                'billing_cycle' => $billingCycle,
                'status' => 'active',
                'amount_paid' => $totalAmount,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'notes' => ucfirst($paymentType) . ' to ' . $plan->name . ' (' . ucfirst($billingCycle) . ')',
            ]);

            if ($owner->status !== 'active') {
                $owner->update(['status' => 'active']);
            }

            $invoiceNumber = $this->nextInvoiceNumber();
            $order = $this->createOrder($totalAmount, $invoiceNumber, [
                'owner_id' => $owner->id,
                'plan' => $plan->slug,
                'type' => $paymentType,
            ]);

            $payment = SubscriptionPayment::create([
                'owner_id' => $owner->id,
                'subscription_id' => $subscription->id,
                'plan_id' => $plan->id,
                'invoice_number' => $invoiceNumber,
                'transaction_id' => 'TXN-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)),
                'razorpay_order_id' => $order['order_id'],
                'razorpay_payment_id' => 'pay_' . Str::upper(Str::random(12)),
                'amount' => $amount,
                'gst_amount' => $gstAmount,
                'total_amount' => $totalAmount,
                'currency' => 'INR',
                'payment_method' => $paymentMethod,
                'payment_type' => $paymentType,
                'status' => 'paid',
                'paid_at' => now(),
                'meta' => [
                    'base_registration_price' => (float) $plan->base_registration_price,
                    'services_addon_price' => (float) $plan->services_addon_price,
                    'analytics_leads_addon_price' => (float) $plan->analytics_leads_addon_price,
                    'billing_cycle' => $billingCycle,
                ],
            ]);

            activity_log(
                'subscription.' . $paymentType,
                sprintf(
                    '%s completed %s (%s) for %s — ₹%s (%s)',
                    $owner->business_name,
                    $plan->name,
                    ucfirst($billingCycle),
                    $paymentType,
                    number_format($totalAmount, 2),
                    $invoiceNumber
                ),
                $payment,
                $owner->id
            );

            return $payment;
        });
    }

    protected function nextInvoiceNumber(): string
    {
        $sequence = ((int) SubscriptionPayment::max('id')) + 1001;
        do {
            $invoice = 'INV-' . now()->format('Y') . '-' . str_pad((string) $sequence++, 4, '0', STR_PAD_LEFT);
        } while (SubscriptionPayment::where('invoice_number', $invoice)->exists());

        return $invoice;
    }
}
