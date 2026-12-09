<?php

namespace App\Services;

use App\Models\Owner;
use App\Models\PaymentGatewaySetting;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
<<<<<<< HEAD
use Illuminate\Support\Str;
=======
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
>>>>>>> b3fb39d (Changes)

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
<<<<<<< HEAD
                'mode' => 'test',
=======
                'key_id' => config('services.razorpay.key_id') ?: null,
                'key_secret' => config('services.razorpay.key_secret') ?: null,
                'webhook_secret' => config('services.razorpay.webhook_secret') ?: null,
                'mode' => in_array(config('services.razorpay.mode'), ['test', 'live'], true)
                    ? config('services.razorpay.mode')
                    : 'test',
>>>>>>> b3fb39d (Changes)
                'is_active' => true,
            ]
        );
    }

<<<<<<< HEAD
    /**
     * Create a Razorpay order if live/test credentials are configured, or generate a local sandbox order ID.
     *
     * @return array{order_id: string, key_id: ?string, is_sandbox: bool, mode: string}
=======
    public function isSandboxKey(?string $keyId): bool
    {
        return empty($keyId)
            || str_starts_with($keyId, 'rzp_test_demo')
            || str_starts_with($keyId, 'rzp_demo');
    }

    /**
     * Determine whether real Razorpay Orders & Checkout JS should be used.
     */
    public function isLiveCheckoutConfigured(?PaymentGatewaySetting $gateway = null): bool
    {
        $gateway ??= $this->getGateway();

        return (bool) $gateway->is_active
            && ! $this->isSandboxKey($gateway->key_id)
            && ! empty($gateway->key_secret);
    }

    /**
     * Create a Razorpay order via REST API when live/test keys are configured,
     * or generate a deterministic local sandbox order ID when using demo keys.
     *
     * @return array{order_id: string, key_id: string, amount_paise: int, currency: string, is_sandbox: bool, mode: string}
     *
     * @throws ValidationException
>>>>>>> b3fb39d (Changes)
     */
    public function createOrder(float $amountInInr, string $receipt, array $notes = []): array
    {
        $gateway = $this->getGateway();
<<<<<<< HEAD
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
=======

        if (! $gateway->is_active) {
            throw ValidationException::withMessages([
                'payment' => 'Razorpay payment gateway is currently disabled by the platform administrator.',
            ]);
        }

        $amountPaise = max(100, (int) round($amountInInr * 100));
        $cleanReceipt = Str::limit(preg_replace('/[^A-Za-z0-9_-]/', '', $receipt) ?: 'RCPT', 40, '');
        $cleanNotes = [];
        foreach (array_slice($notes, 0, 15, true) as $key => $val) {
            $cleanNotes[(string) $key] = Str::limit(is_scalar($val) ? (string) $val : json_encode($val), 250, '');
        }

        if ($this->isLiveCheckoutConfigured($gateway)) {
            try {
                $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)
                    ->timeout(12)
                    ->post('https://api.razorpay.com/v1/orders', [
                        'amount' => $amountPaise,
                        'currency' => 'INR',
                        'receipt' => $cleanReceipt,
                        'notes' => $cleanNotes,
>>>>>>> b3fb39d (Changes)
                    ]);

                if ($response->successful() && $response->json('id')) {
                    return [
                        'order_id' => $response->json('id'),
                        'key_id' => $gateway->key_id,
<<<<<<< HEAD
=======
                        'amount_paise' => $amountPaise,
                        'currency' => 'INR',
>>>>>>> b3fb39d (Changes)
                        'is_sandbox' => false,
                        'mode' => $gateway->mode,
                    ];
                }
<<<<<<< HEAD
            } catch (\Throwable) {
                // Fall back gracefully to local test checkout when offline or without live keys.
=======

                $errorMsg = $response->json('error.description')
                    ?: 'Gateway returned HTTP ' . $response->status();

                Log::warning('Razorpay order creation rejected', [
                    'status' => $response->status(),
                    'receipt' => $cleanReceipt,
                    'error' => $errorMsg,
                ]);

                throw ValidationException::withMessages([
                    'payment' => 'Unable to initialize Razorpay payment order: ' . $errorMsg,
                ]);
            } catch (ValidationException $e) {
                throw $e;
            } catch (\Throwable $e) {
                Log::warning('Razorpay order API exception', [
                    'receipt' => $cleanReceipt,
                    'message' => $e->getMessage(),
                ]);

                throw ValidationException::withMessages([
                    'payment' => 'Unable to connect to Razorpay right now. Please try again shortly.',
                ]);
>>>>>>> b3fb39d (Changes)
            }
        }

        return [
            'order_id' => 'order_test_' . Str::upper(Str::random(10)),
            'key_id' => $gateway->key_id ?: 'rzp_test_demo_saimantech',
<<<<<<< HEAD
=======
            'amount_paise' => $amountPaise,
            'currency' => 'INR',
>>>>>>> b3fb39d (Changes)
            'is_sandbox' => true,
            'mode' => $gateway->mode,
        ];
    }

    /**
<<<<<<< HEAD
     * Verify Razorpay HMAC-SHA256 payment signature.
=======
     * Fetch payment details from Razorpay REST API for server-side verification & method resolution.
     */
    public function fetchPayment(string $paymentId): ?array
    {
        $gateway = $this->getGateway();
        if (! $this->isLiveCheckoutConfigured($gateway) || str_starts_with($paymentId, 'pay_test_')) {
            return null;
        }

        try {
            $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)
                ->timeout(10)
                ->get('https://api.razorpay.com/v1/payments/' . urlencode($paymentId));

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Throwable $e) {
            Log::warning('Razorpay payment fetch failed', [
                'payment_id' => $paymentId,
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Capture an authorized Razorpay payment when auto-capture is disabled on the merchant account.
     */
    public function ensurePaymentCaptured(string $paymentId, int $amountPaise): ?array
    {
        $payment = $this->fetchPayment($paymentId);
        if (! $payment) {
            return null;
        }

        if (($payment['status'] ?? null) === 'authorized') {
            $gateway = $this->getGateway();
            try {
                $captureRes = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)
                    ->timeout(10)
                    ->post('https://api.razorpay.com/v1/payments/' . urlencode($paymentId) . '/capture', [
                        'amount' => $amountPaise,
                        'currency' => 'INR',
                    ]);

                if ($captureRes->successful()) {
                    return $captureRes->json();
                }
            } catch (\Throwable $e) {
                Log::warning('Razorpay payment capture failed', [
                    'payment_id' => $paymentId,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $payment;
    }

    public function mapRazorpayMethod(?string $razorpayMethod, string $fallback = 'razorpay_upi'): string
    {
        return match ($razorpayMethod) {
            'upi' => 'razorpay_upi',
            'card' => 'razorpay_card',
            'netbanking' => 'razorpay_netbanking',
            default => $fallback,
        };
    }

    /**
     * Verify Razorpay HMAC-SHA256 Checkout payment signature.
>>>>>>> b3fb39d (Changes)
     */
    public function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $gateway = $this->getGateway();
<<<<<<< HEAD
        if (empty($gateway->key_secret)) {
=======
        if (empty($gateway->key_secret) || empty($orderId) || empty($paymentId) || empty($signature)) {
>>>>>>> b3fb39d (Changes)
            return false;
        }

        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $gateway->key_secret);

        return hash_equals($expected, $signature);
    }

    /**
<<<<<<< HEAD
=======
     * Verify incoming Razorpay Webhook HMAC-SHA256 signature.
     */
    public function verifyWebhookSignature(string $rawPayload, string $signatureHeader): bool
    {
        $gateway = $this->getGateway();
        if (empty($gateway->webhook_secret) || empty($signatureHeader)) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawPayload, $gateway->webhook_secret);

        return hash_equals($expected, $signatureHeader);
    }

    /**
>>>>>>> b3fb39d (Changes)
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

<<<<<<< HEAD
        if (str_starts_with($gateway->key_id, 'rzp_test_demo')) {
=======
        if ($this->isSandboxKey($gateway->key_id)) {
>>>>>>> b3fb39d (Changes)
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
<<<<<<< HEAD
     * Activate an Owner's registration/plan subscription and mark the payment as paid.
=======
     * Activate an Owner's registration/plan subscription and mark the payment as paid (idempotent).
>>>>>>> b3fb39d (Changes)
     */
    public function completeOwnerSubscriptionPayment(
        SubscriptionPayment $payment,
        string $method = 'razorpay_upi',
<<<<<<< HEAD
        ?string $gatewayPaymentId = null
    ): SubscriptionPayment {
        return DB::transaction(function () use ($payment, $method, $gatewayPaymentId): SubscriptionPayment {
=======
        ?string $gatewayPaymentId = null,
        ?string $gatewaySignature = null
    ): SubscriptionPayment {
        return DB::transaction(function () use ($payment, $method, $gatewayPaymentId, $gatewaySignature): SubscriptionPayment {
            $payment = SubscriptionPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status === 'paid') {
                return $payment->fresh();
            }

>>>>>>> b3fb39d (Changes)
            $subscription = $payment->subscription;
            $plan = $payment->plan;
            $owner = $payment->owner;

            $startsAt = now();
            $endsAt = $subscription && $subscription->billing_cycle === 'yearly'
                ? now()->addYear()
                : now()->addMonth();

<<<<<<< HEAD
            $payment->update([
                'razorpay_payment_id' => $gatewayPaymentId ?: ('pay_' . Str::upper(Str::random(12))),
=======
            // Cancel any previous active/trialing/pending subscriptions cleanly only after payment succeeds
            if ($owner) {
                $owner->subscriptions()
                    ->where('id', '!=', $subscription?->id ?? 0)
                    ->whereIn('status', ['active', 'trialing', 'pending_payment'])
                    ->update(['status' => 'cancelled']);
            }

            $payment->update([
                'razorpay_payment_id' => $gatewayPaymentId ?: ($payment->razorpay_payment_id ?: ('pay_' . Str::upper(Str::random(12)))),
                'razorpay_signature' => $gatewaySignature ?: $payment->razorpay_signature,
>>>>>>> b3fb39d (Changes)
                'transaction_id' => $payment->transaction_id ?: ('TXN-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6))),
                'payment_method' => $method,
                'status' => 'paid',
                'paid_at' => now(),
<<<<<<< HEAD
=======
                'failure_reason' => null,
>>>>>>> b3fb39d (Changes)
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
<<<<<<< HEAD
     * Create an initial pending subscription + invoice for a newly registered Turf Owner.
     */
    public function initiateOwnerRegistrationCheckout(Owner $owner, Plan $plan, string $billingCycle = 'monthly'): SubscriptionPayment
    {
        return DB::transaction(function () use ($owner, $plan, $billingCycle): SubscriptionPayment {
=======
     * Create an initial pending subscription + Razorpay order for a newly registered Turf Owner.
     */
    public function initiateOwnerRegistrationCheckout(Owner $owner, Plan $plan, string $billingCycle = 'monthly'): SubscriptionPayment
    {
        return $this->createPendingSubscriptionOrder($owner, $plan, $billingCycle, 'registration');
    }

    /**
     * Create a pending subscription + Razorpay order when an active Owner upgrades/renews via Checkout JS.
     */
    public function initiateOwnerPlanChangeCheckout(Owner $owner, Plan $plan, string $billingCycle = 'monthly'): SubscriptionPayment
    {
        $currentSub = $owner->activeSubscription();
        $paymentType = ($currentSub && (int) $currentSub->plan_id === (int) $plan->id)
            ? 'renewal'
            : 'upgrade';

        return $this->createPendingSubscriptionOrder($owner, $plan, $billingCycle, $paymentType);
    }

    /**
     * Refresh an existing pending subscription payment with a live Razorpay order if needed.
     */
    public function refreshPendingSubscriptionOrder(SubscriptionPayment $payment): SubscriptionPayment
    {
        if ($payment->status !== 'pending' || ! $this->isLiveCheckoutConfigured()) {
            return $payment;
        }

        if (empty($payment->razorpay_order_id) || str_starts_with($payment->razorpay_order_id, 'order_test_')) {
            $order = $this->createOrder((float) $payment->total_amount, $payment->invoice_number, [
                'owner_id' => $payment->owner_id,
                'plan_id' => $payment->plan_id,
                'invoice' => $payment->invoice_number,
            ]);

            $payment->update([
                'razorpay_order_id' => $order['order_id'],
            ]);
        }

        return $payment->fresh(['plan', 'subscription']);
    }

    /**
     * Direct sandbox / server-verified subscription switch or upgrade helper.
     */
    public function switchOrUpgradeOwnerSubscription(
        Owner $owner,
        Plan $plan,
        string $billingCycle = 'monthly',
        string $paymentMethod = 'razorpay_upi',
        ?string $gatewayPaymentId = null,
        ?string $gatewaySignature = null
    ): SubscriptionPayment {
        $pending = $this->initiateOwnerPlanChangeCheckout($owner, $plan, $billingCycle);

        return $this->completeOwnerSubscriptionPayment(
            $pending,
            $paymentMethod,
            $gatewayPaymentId,
            $gatewaySignature
        );
    }

    protected function createPendingSubscriptionOrder(
        Owner $owner,
        Plan $plan,
        string $billingCycle,
        string $paymentType
    ): SubscriptionPayment {
        return DB::transaction(function () use ($owner, $plan, $billingCycle, $paymentType): SubscriptionPayment {
>>>>>>> b3fb39d (Changes)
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
<<<<<<< HEAD
                'notes' => 'Initial paid owner registration (' . $plan->name . ')',
=======
                'notes' => ucfirst($paymentType) . ' to ' . $plan->name . ' (' . ucfirst($billingCycle) . ')',
>>>>>>> b3fb39d (Changes)
            ]);

            $invoiceNumber = $this->nextInvoiceNumber();
            $order = $this->createOrder($totalAmount, $invoiceNumber, [
                'owner_id' => $owner->id,
                'plan' => $plan->slug,
<<<<<<< HEAD
=======
                'type' => $paymentType,
                'invoice' => $invoiceNumber,
>>>>>>> b3fb39d (Changes)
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
<<<<<<< HEAD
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
=======
                'payment_type' => $paymentType,
                'status' => 'pending',
>>>>>>> b3fb39d (Changes)
                'meta' => [
                    'base_registration_price' => (float) $plan->base_registration_price,
                    'services_addon_price' => (float) $plan->services_addon_price,
                    'analytics_leads_addon_price' => (float) $plan->analytics_leads_addon_price,
                    'billing_cycle' => $billingCycle,
                ],
            ]);
<<<<<<< HEAD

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
=======
>>>>>>> b3fb39d (Changes)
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
