<?php

namespace App\Services;

use App\Models\Owner;
use App\Models\PaymentGatewaySetting;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    private MailNotificationService $mails;

    public function __construct(?MailNotificationService $mails = null)
    {
        $this->mails = $mails ?? app(MailNotificationService::class);
    }

    /**
     * Retrieve the single platform Payment Gateway configuration (Razorpay).
     */
    public function getGateway(): PaymentGatewaySetting
    {
        return PaymentGatewaySetting::firstOrCreate(
            ['provider' => 'razorpay'],
            [
                'display_name' => 'Razorpay',
                'key_id' => config('services.razorpay.key_id') ?: null,
                'key_secret' => config('services.razorpay.key_secret') ?: null,
                'webhook_secret' => config('services.razorpay.webhook_secret') ?: null,
                'mode' => in_array(config('services.razorpay.mode'), ['test', 'live'], true)
                    ? config('services.razorpay.mode')
                    : 'test',
                'is_active' => true,
            ]
        );
    }

    public function isSandboxKey(?string $keyId): bool
    {
        return empty($keyId)
            || str_starts_with($keyId, 'rzp_test_demo')
            || str_starts_with($keyId, 'rzp_demo');
    }

    /**
     * Never allow silent sandbox payment bypasses in production environments.
     */
    public function allowDemoSandboxFallback(): bool
    {
        return ! app()->environment('production');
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
     * Assert payment gateway is safe to accept payments (fail closed in production).
     *
     * @throws ValidationException
     */
    public function assertCheckoutConfiguredOrThrow(?PaymentGatewaySetting $gateway = null): void
    {
        $gateway ??= $this->getGateway();

        if (! $gateway->is_active) {
            throw ValidationException::withMessages([
                'payment' => 'Razorpay payment gateway is currently disabled by the platform administrator.',
            ]);
        }

        if (! $this->isLiveCheckoutConfigured($gateway) && ! $this->allowDemoSandboxFallback()) {
            throw ValidationException::withMessages([
                'payment' => 'Live Razorpay gateway keys are not configured for production. Payments are paused.',
            ]);
        }
    }

    /**
     * Create a Razorpay order via REST API when live/test keys are configured,
     * or generate a deterministic local sandbox order ID when using demo keys.
     *
     * @return array{order_id: string, key_id: string, amount_paise: int, currency: string, is_sandbox: bool, mode: string}
     *
     * @throws ValidationException
     */
    public function createOrder(float $amountInInr, string $receipt, array $notes = []): array
    {
        $gateway = $this->getGateway();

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
                    ]);

                if ($response->successful() && $response->json('id')) {
                    return [
                        'order_id' => $response->json('id'),
                        'key_id' => $gateway->key_id,
                        'amount_paise' => $amountPaise,
                        'currency' => 'INR',
                        'is_sandbox' => false,
                        'mode' => $gateway->mode,
                    ];
                }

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
            }
        }

        if (! $this->allowDemoSandboxFallback()) {
            throw ValidationException::withMessages([
                'payment' => 'Live Razorpay gateway keys are missing in production.',
            ]);
        }

        return [
            'order_id' => 'order_test_' . Str::upper(Str::random(10)),
            'key_id' => $gateway->key_id ?: 'rzp_test_demo_saimantech',
            'amount_paise' => $amountPaise,
            'currency' => 'INR',
            'is_sandbox' => true,
            'mode' => $gateway->mode,
        ];
    }

    /**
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
     */
    public function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $gateway = $this->getGateway();
        if (empty($gateway->key_secret) || empty($orderId) || empty($paymentId) || empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $gateway->key_secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Verify Razorpay Subscriptions HMAC-SHA256 signature (payment_id|subscription_id).
     */
    public function verifySubscriptionSignature(string $paymentId, string $subscriptionId, string $signature): bool
    {
        $gateway = $this->getGateway();
        if (empty($gateway->key_secret) || empty($paymentId) || empty($subscriptionId) || empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $paymentId . '|' . $subscriptionId, $gateway->key_secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Ensure a Razorpay Plan exists for monthly or yearly billing cycle and persist its ID.
     *
     * @throws ValidationException
     */
    public function ensureRazorpayPlanId(Plan $plan, string $billingCycle = 'monthly', bool $forceCreate = false): string
    {
        $cycle = $billingCycle === 'yearly' ? 'yearly' : 'monthly';
        $field = $cycle === 'yearly' ? 'razorpay_yearly_plan_id' : 'razorpay_monthly_plan_id';

        if (! $forceCreate && ! empty($plan->{$field})) {
            return (string) $plan->{$field};
        }

        $gateway = $this->getGateway();
        if (! $gateway->is_active) {
            throw ValidationException::withMessages([
                'payment' => 'Razorpay payment gateway is currently disabled by the platform administrator.',
            ]);
        }

        $baseAmount = $cycle === 'yearly' ? (float) $plan->yearly_price : (float) $plan->monthly_price;
        $gstRate = (bool) setting('gst_enabled', false) ? (float) setting('gst_percentage', 18) : 0.0;
        $totalAmount = round($baseAmount + round($baseAmount * ($gstRate / 100), 2), 2);
        $amountPaise = max(100, (int) round($totalAmount * 100));

        if (! $this->isLiveCheckoutConfigured($gateway)) {
            $this->assertCheckoutConfiguredOrThrow($gateway);

            $sandboxPlanId = 'plan_test_' . Str::upper(Str::random(10));
            $plan->update([
                $field => $sandboxPlanId,
                'razorpay_synced_at' => now(),
            ]);

            return $sandboxPlanId;
        }

        try {
            $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)
                ->timeout(12)
                ->post('https://api.razorpay.com/v1/plans', [
                    'period' => $cycle,
                    'interval' => 1,
                    'item' => [
                        'name' => Str::limit($plan->name . ' (' . ucfirst($cycle) . ')', 80, ''),
                        'amount' => $amountPaise,
                        'currency' => 'INR',
                        'description' => Str::limit($plan->tagline ?: ($plan->name . ' SaaS Plan'), 250, ''),
                    ],
                    'notes' => [
                        'yourturf_plan_id' => (string) $plan->id,
                        'plan_slug' => (string) $plan->slug,
                        'billing_cycle' => $cycle,
                    ],
                ]);

            if ($response->successful() && $response->json('id')) {
                $rzpPlanId = (string) $response->json('id');
                $plan->update([
                    $field => $rzpPlanId,
                    'razorpay_synced_at' => now(),
                ]);

                return $rzpPlanId;
            }

            $errorMsg = $response->json('error.description') ?: 'Gateway returned HTTP ' . $response->status();
            Log::warning('Razorpay plan creation failed', [
                'plan_id' => $plan->id,
                'cycle' => $cycle,
                'status' => $response->status(),
                'error' => $errorMsg,
            ]);

            throw ValidationException::withMessages([
                'payment' => 'Unable to sync plan with Razorpay: ' . $errorMsg,
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Razorpay plan API exception', ['plan_id' => $plan->id, 'message' => $e->getMessage()]);

            throw ValidationException::withMessages([
                'payment' => 'Unable to reach Razorpay Plans API right now. Please try again shortly.',
            ]);
        }
    }

    /**
     * Sync both monthly and yearly Razorpay Plan definitions for Admin panel usage.
     *
     * @return array{monthly_plan_id: string, yearly_plan_id: string}
     */
    public function syncPlanToRazorpay(Plan $plan, bool $forceCreate = false): array
    {
        return [
            'monthly_plan_id' => $this->ensureRazorpayPlanId($plan, 'monthly', $forceCreate),
            'yearly_plan_id' => $this->ensureRazorpayPlanId($plan, 'yearly', $forceCreate),
        ];
    }

    /**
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

        if ($this->isSandboxKey($gateway->key_id)) {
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
     * Issue a real Razorpay refund via REST API when live checkout is active.
     *
     * @return array{ok: bool, refund_id: ?string, status: string, error: ?string}
     */
    public function refundPayment(string $gatewayPaymentId, float $amountInInr, array $notes = []): array
    {
        $gateway = $this->getGateway();
        $amountPaise = max(100, (int) round($amountInInr * 100));

        if ($gatewayPaymentId === '') {
            return [
                'ok' => false,
                'refund_id' => null,
                'status' => 'failed',
                'error' => 'Missing Razorpay payment ID for refund.',
            ];
        }

        $isMockPaymentId = str_starts_with($gatewayPaymentId, 'pay_test_')
            || str_starts_with($gatewayPaymentId, 'pay_seed_')
            || str_starts_with($gatewayPaymentId, 'pay_');

        if ($this->isLiveCheckoutConfigured($gateway) && ! str_starts_with($gatewayPaymentId, 'pay_test_') && ! str_starts_with($gatewayPaymentId, 'pay_seed_')) {
            try {
                $cleanNotes = [];
                foreach (array_slice($notes, 0, 15, true) as $k => $v) {
                    $cleanNotes[(string) $k] = Str::limit(is_scalar($v) ? (string) $v : json_encode($v), 250, '');
                }

                $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)
                    ->timeout(12)
                    ->post('https://api.razorpay.com/v1/payments/' . urlencode($gatewayPaymentId) . '/refund', [
                        'amount' => $amountPaise,
                        'speed' => 'normal',
                        'notes' => $cleanNotes,
                    ]);

                if ($response->successful() && $response->json('id')) {
                    return [
                        'ok' => true,
                        'refund_id' => (string) $response->json('id'),
                        'status' => 'processed',
                        'error' => null,
                    ];
                }

                $errorMsg = $response->json('error.description') ?: ('HTTP ' . $response->status());
                Log::warning('Razorpay refund failed', [
                    'payment_id' => $gatewayPaymentId,
                    'amount_paise' => $amountPaise,
                    'error' => $errorMsg,
                ]);

                return [
                    'ok' => false,
                    'refund_id' => null,
                    'status' => 'failed',
                    'error' => $errorMsg,
                ];
            } catch (\Throwable $e) {
                Log::warning('Razorpay refund exception', [
                    'payment_id' => $gatewayPaymentId,
                    'message' => $e->getMessage(),
                ]);

                return [
                    'ok' => false,
                    'refund_id' => null,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
            }
        }

        if (! $this->allowDemoSandboxFallback()) {
            return [
                'ok' => false,
                'refund_id' => null,
                'status' => 'failed',
                'error' => 'Live Razorpay credentials required for production refunds.',
            ];
        }

        return [
            'ok' => true,
            'refund_id' => 'rfnd_test_' . Str::upper(Str::random(10)),
            'status' => 'processed',
            'error' => null,
        ];
    }

    /**
     * Activate an Owner's registration/plan subscription and mark the payment as paid (idempotent).
     */
    public function completeOwnerSubscriptionPayment(
        SubscriptionPayment $payment,
        string $method = 'razorpay_upi',
        ?string $gatewayPaymentId = null,
        ?string $gatewaySignature = null
    ): SubscriptionPayment {
        $wasNewlyCompleted = false;
        $priorAutoRenewSubIds = [];

        $completed = DB::transaction(function () use ($payment, $method, $gatewayPaymentId, $gatewaySignature, &$wasNewlyCompleted, &$priorAutoRenewSubIds): SubscriptionPayment {
            $payment = SubscriptionPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status === 'paid') {
                return $payment->fresh();
            }

            $wasNewlyCompleted = true;
            $subscription = $payment->subscription;
            $plan = $payment->plan;
            $owner = $payment->owner;

            $startsAt = now();
            $endsAt = ($plan && $plan->is_free)
                ? null
                : ($subscription && $subscription->billing_cycle === 'yearly' ? now()->addYear() : now()->addMonth());

            // Cancel any previous active/trialing/pending subscriptions in DB and capture Razorpay subscription IDs to cancel remotely
            if ($owner) {
                $priorSubs = $owner->subscriptions()
                    ->where('id', '!=', $subscription?->id ?? 0)
                    ->whereIn('status', ['active', 'trialing', 'pending_payment'])
                    ->get();

                foreach ($priorSubs as $priorSub) {
                    if ($priorSub->auto_renew && ! empty($priorSub->razorpay_subscription_id)) {
                        $priorAutoRenewSubIds[] = (string) $priorSub->razorpay_subscription_id;
                    }

                    $priorSub->update([
                        'status' => 'cancelled',
                        'auto_renew' => false,
                        'cancelled_at' => now(),
                        'next_billing_at' => null,
                    ]);
                }
            }

            $payment->update([
                'razorpay_payment_id' => $gatewayPaymentId ?: ($payment->razorpay_payment_id ?: ('pay_' . Str::upper(Str::random(12)))),
                'razorpay_signature' => $gatewaySignature ?: $payment->razorpay_signature,
                'transaction_id' => $payment->transaction_id ?: ('TXN-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6))),
                'payment_method' => $method,
                'status' => 'paid',
                'paid_at' => now(),
                'failure_reason' => null,
            ]);

            if ($subscription) {
                $subscription->update([
                    'status' => 'active',
                    'amount_paid' => $payment->total_amount,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'next_billing_at' => $subscription->auto_renew ? $endsAt : null,
                    'cancelled_at' => null,
                    'expiry_reminder_sent_at' => null,
                ]);
            }

            if ($owner) {
                $ownerUpdates = [
                    'pending_plan_id' => null,
                    'pending_billing_cycle' => null,
                    'pending_auto_renew' => false,
                ];
                if ($owner->status === 'pending') {
                    $ownerUpdates['status'] = 'active';
                }
                if ($payment->is_verification_fee || (float) $payment->total_amount > 0) {
                    $ownerUpdates['verification_fee_paid'] = true;
                }
                $owner->update($ownerUpdates);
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

            return $payment->fresh(['owner.user', 'subscription.plan', 'plan']);
        });

        // Cancel replaced Razorpay recurring subscriptions on Razorpay API outside DB locks so owners are never billed twice
        foreach (array_unique($priorAutoRenewSubIds) as $oldRzpSubId) {
            $this->cancelRemoteRazorpaySubscriptionId($oldRzpSubId, false);
        }

        if ($wasNewlyCompleted && $completed->owner && $completed->subscription) {
            $eventType = match ($completed->payment_type) {
                'upgrade' => 'upgraded',
                'renewal' => 'renewed',
                default => 'activated',
            };

            $this->mails->sendSubscriptionLifecycle(
                $completed->owner,
                $completed->subscription,
                $completed,
                $eventType
            );
        }

        return $completed;
    }

    /**
     * Cancel an existing Razorpay Subscription ID directly via REST API (used after plan upgrades).
     */
    public function cancelRemoteRazorpaySubscriptionId(string $rzpSubId, bool $cancelAtCycleEnd = false): void
    {
        $gateway = $this->getGateway();
        if (
            $rzpSubId === ''
            || str_starts_with($rzpSubId, 'sub_test_')
            || ! $this->isLiveCheckoutConfigured($gateway)
        ) {
            return;
        }

        try {
            $res = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)
                ->timeout(10)
                ->post('https://api.razorpay.com/v1/subscriptions/' . urlencode($rzpSubId) . '/cancel', [
                    'cancel_at_cycle_end' => $cancelAtCycleEnd ? 1 : 0,
                ]);

            if (! $res->successful() && $res->status() !== 400) {
                Log::warning('Failed to cancel replaced Razorpay subscription remotely', [
                    'razorpay_subscription_id' => $rzpSubId,
                    'status' => $res->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Exception cancelling replaced Razorpay subscription remotely', [
                'razorpay_subscription_id' => $rzpSubId,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Create or return a pending one-time Owner Signup Verification Fee Razorpay order (no subscription plan).
     */
    public function initiateOwnerVerificationCheckout(Owner $owner, float $amount): SubscriptionPayment
    {
        $amount = max(1.0, round($amount, 2));

        $existing = SubscriptionPayment::where('owner_id', $owner->id)
            ->where('status', 'pending')
            ->where('is_verification_fee', true)
            ->latest('id')
            ->first();

        if ($existing && abs((float) $existing->total_amount - $amount) < 0.01) {
            return $this->refreshPendingSubscriptionOrder($existing);
        }

        if ($existing) {
            $existing->update([
                'status' => 'failed',
                'failure_reason' => 'Verification fee amount updated before payment',
            ]);
        }

        $invoiceNumber = $this->nextInvoiceNumber();

        $order = $this->createOrder($amount, $invoiceNumber, [
            'owner_id' => $owner->id,
            'type' => 'owner_signup_verification',
            'invoice' => $invoiceNumber,
        ]);

        return SubscriptionPayment::create([
            'owner_id' => $owner->id,
            'subscription_id' => null,
            'plan_id' => null,
            'invoice_number' => $invoiceNumber,
            'razorpay_order_id' => $order['order_id'],
            'amount' => $amount,
            'gst_amount' => 0.00,
            'total_amount' => $amount,
            'currency' => 'INR',
            'payment_method' => 'razorpay_' . $order['mode'],
            'payment_type' => 'registration',
            'is_verification_fee' => true,
            'status' => 'pending',
            'meta' => [
                'verification_fee' => $amount,
                'model' => 'single_commission',
            ],
        ]);
    }

    /**
     * Create an initial pending subscription + Razorpay order/subscription for a newly registered Turf Owner.
     */
    public function initiateOwnerRegistrationCheckout(Owner $owner, Plan $plan, string $billingCycle = 'monthly', bool $autoRenew = false): SubscriptionPayment
    {
        if ($plan->is_free) {
            return $this->createPendingSubscriptionOrder($owner, $plan, $billingCycle, 'registration');
        }

        return $autoRenew
            ? $this->createPendingAutoRenewSubscription($owner, $plan, $billingCycle, 'registration')
            : $this->createPendingSubscriptionOrder($owner, $plan, $billingCycle, 'registration');
    }

    /**
     * Activate a ₹0 Free plan directly when no verification payment is required (idempotent).
     */
    public function activateFreePlanDirectly(Owner $owner, Plan $plan): Subscription
    {
        $priorAutoRenewSubIds = [];

        $sub = DB::transaction(function () use ($owner, $plan, &$priorAutoRenewSubIds): Subscription {
            $priorSubs = $owner->subscriptions()
                ->whereIn('status', ['active', 'trialing', 'pending_payment'])
                ->get();

            foreach ($priorSubs as $priorSub) {
                if ($priorSub->auto_renew && ! empty($priorSub->razorpay_subscription_id)) {
                    $priorAutoRenewSubIds[] = (string) $priorSub->razorpay_subscription_id;
                }

                $priorSub->update([
                    'status' => 'cancelled',
                    'auto_renew' => false,
                    'cancelled_at' => now(),
                    'next_billing_at' => null,
                ]);
            }

            $subscription = Subscription::create([
                'owner_id' => $owner->id,
                'plan_id' => $plan->id,
                'billing_cycle' => 'monthly',
                'auto_renew' => false,
                'status' => 'active',
                'amount_paid' => 0,
                'starts_at' => now(),
                'ends_at' => null,
                'notes' => "Active on {$plan->name} (Commission model)",
            ]);

            $owner->update([
                'status' => 'active',
                'pending_plan_id' => null,
                'pending_billing_cycle' => null,
                'pending_auto_renew' => false,
            ]);

            return $subscription;
        });

        foreach (array_unique($priorAutoRenewSubIds) as $oldRzpSubId) {
            $this->cancelRemoteRazorpaySubscriptionId($oldRzpSubId, false);
        }

        return $sub;
    }

    /**
     * Create a pending subscription + Razorpay order/subscription when an active Owner upgrades/renews via Checkout JS.
     */
    public function initiateOwnerPlanChangeCheckout(Owner $owner, Plan $plan, string $billingCycle = 'monthly', bool $autoRenew = false): SubscriptionPayment
    {
        $currentSub = $owner->activeSubscription();
        $paymentType = ($currentSub && (int) $currentSub->plan_id === (int) $plan->id)
            ? 'renewal'
            : 'upgrade';

        if ($plan->is_free) {
            return $this->createPendingSubscriptionOrder($owner, $plan, $billingCycle, $paymentType);
        }

        return $autoRenew
            ? $this->createPendingAutoRenewSubscription($owner, $plan, $billingCycle, $paymentType)
            : $this->createPendingSubscriptionOrder($owner, $plan, $billingCycle, $paymentType);
    }

    /**
     * Create a recurring Razorpay Subscription for automatic monthly/yearly renewals.
     *
     * @throws ValidationException
     */
    public function createPendingAutoRenewSubscription(
        Owner $owner,
        Plan $plan,
        string $billingCycle = 'monthly',
        string $paymentType = 'upgrade'
    ): SubscriptionPayment {
        $cycle = $billingCycle === 'yearly' ? 'yearly' : 'monthly';
        $amount = $cycle === 'yearly' ? (float) $plan->yearly_price : (float) $plan->monthly_price;
        $gstRate = (bool) setting('gst_enabled', false) ? (float) setting('gst_percentage', 18) : 0.0;
        $gstAmount = round($amount * ($gstRate / 100), 2);
        $totalAmount = round($amount + $gstAmount, 2);

        $rzpPlanId = $this->ensureRazorpayPlanId($plan, $cycle);
        $invoiceNumber = $this->nextInvoiceNumber();
        $gateway = $this->getGateway();
        $this->assertCheckoutConfiguredOrThrow($gateway);

        $rzpSubscriptionId = 'sub_test_' . Str::upper(Str::random(10));
        $rzpShortUrl = null;
        $mode = $gateway->mode;

        if ($this->isLiveCheckoutConfigured($gateway)) {
            try {
                $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)
                    ->timeout(12)
                    ->post('https://api.razorpay.com/v1/subscriptions', [
                        'plan_id' => $rzpPlanId,
                        'total_count' => $cycle === 'yearly' ? 10 : 60,
                        'quantity' => 1,
                        'customer_notify' => 1,
                        'notes' => [
                            'owner_id' => (string) $owner->id,
                            'plan' => $plan->slug,
                            'type' => $paymentType,
                            'billing_cycle' => $cycle,
                            'invoice' => $invoiceNumber,
                        ],
                    ]);

                if (! $response->successful() || ! $response->json('id')) {
                    $errorMsg = $response->json('error.description') ?: 'Gateway returned HTTP ' . $response->status();
                    Log::warning('Razorpay subscription creation failed', [
                        'owner_id' => $owner->id,
                        'plan_id' => $plan->id,
                        'error' => $errorMsg,
                    ]);

                    throw ValidationException::withMessages([
                        'payment' => 'Unable to start Razorpay Auto-Renewal subscription: ' . $errorMsg,
                    ]);
                }

                $rzpSubscriptionId = (string) $response->json('id');
                $rzpShortUrl = $response->json('short_url') ? (string) $response->json('short_url') : null;
            } catch (ValidationException $e) {
                throw $e;
            } catch (\Throwable $e) {
                Log::warning('Razorpay subscription API exception', [
                    'owner_id' => $owner->id,
                    'message' => $e->getMessage(),
                ]);

                throw ValidationException::withMessages([
                    'payment' => 'Unable to reach Razorpay Subscriptions API right now. Please try again shortly.',
                ]);
            }
        }

        return DB::transaction(function () use (
            $owner,
            $plan,
            $cycle,
            $paymentType,
            $amount,
            $gstAmount,
            $totalAmount,
            $rzpPlanId,
            $rzpSubscriptionId,
            $rzpShortUrl,
            $invoiceNumber,
            $mode
        ): SubscriptionPayment {
            $subscription = Subscription::create([
                'owner_id' => $owner->id,
                'plan_id' => $plan->id,
                'razorpay_subscription_id' => $rzpSubscriptionId,
                'razorpay_plan_id' => $rzpPlanId,
                'razorpay_short_url' => $rzpShortUrl,
                'billing_cycle' => $cycle,
                'auto_renew' => true,
                'status' => 'pending_payment',
                'amount_paid' => 0,
                'notes' => 'Auto-Renew ' . ucfirst($paymentType) . ' to ' . $plan->name . ' (' . ucfirst($cycle) . ')',
            ]);

            return SubscriptionPayment::create([
                'owner_id' => $owner->id,
                'subscription_id' => $subscription->id,
                'plan_id' => $plan->id,
                'invoice_number' => $invoiceNumber,
                'razorpay_order_id' => null,
                'razorpay_subscription_id' => $rzpSubscriptionId,
                'amount' => $amount,
                'gst_amount' => $gstAmount,
                'total_amount' => $totalAmount,
                'currency' => 'INR',
                'payment_method' => 'razorpay_' . $mode,
                'payment_type' => $paymentType,
                'status' => 'pending',
                'meta' => [
                    'base_registration_price' => (float) $plan->base_registration_price,
                    'services_addon_price' => (float) $plan->services_addon_price,
                    'analytics_leads_addon_price' => (float) $plan->analytics_leads_addon_price,
                    'billing_cycle' => $cycle,
                    'auto_renew' => true,
                    'razorpay_plan_id' => $rzpPlanId,
                ],
            ]);
        });
    }

    /**
     * Reconcile Razorpay `subscription.charged` / `subscription.activated` webhook asynchronously (idempotent).
     */
    public function handleWebhookSubscriptionCharged(array $subscriptionEntity, array $paymentEntity = []): ?SubscriptionPayment
    {
        $rzpSubId = (string) ($subscriptionEntity['id'] ?? $paymentEntity['subscription_id'] ?? '');
        if ($rzpSubId === '') {
            return null;
        }

        $subscription = Subscription::with(['owner.user', 'plan'])
            ->where('razorpay_subscription_id', $rzpSubId)
            ->first();

        if (! $subscription || ! $subscription->owner || ! $subscription->plan) {
            return null;
        }

        $paymentId = ! empty($paymentEntity['id']) ? (string) $paymentEntity['id'] : null;
        $invoiceId = ! empty($paymentEntity['invoice_id']) ? (string) $paymentEntity['invoice_id'] : null;
        $method = $this->mapRazorpayMethod($paymentEntity['method'] ?? null);

        $periodEnd = ! empty($subscriptionEntity['current_end'])
            ? Carbon::createFromTimestamp((int) $subscriptionEntity['current_end'])
            : ($subscription->billing_cycle === 'yearly' ? now()->addYear() : now()->addMonth());

        // Require a real Razorpay payment ID before creating any paid cycle invoice
        if (! $paymentId) {
            return null;
        }

        // Guard against stale cancelled/upgraded Razorpay subscriptions re-activating locally
        $ownerActive = $subscription->owner->activeSubscription();
        if (
            $subscription->status === 'cancelled'
            || $subscription->cancelled_at !== null
            || ($ownerActive && (int) $ownerActive->id !== (int) $subscription->id)
        ) {
            Log::warning('Stray webhook payment arrived for cancelled/replaced Razorpay subscription; cancelling and refunding', [
                'razorpay_subscription_id' => $rzpSubId,
                'payment_id' => $paymentId,
            ]);

            $this->cancelRemoteRazorpaySubscriptionId($rzpSubId, false);
            $chargedInr = isset($paymentEntity['amount']) && (int) $paymentEntity['amount'] > 0
                ? round(((float) $paymentEntity['amount']) / 100, 2)
                : (float) ($subscription->billing_cycle === 'yearly' ? $subscription->plan->yearly_price : $subscription->plan->monthly_price);
            $this->refundPayment($paymentId, $chargedInr, [
                'reason' => 'Stale payment captured on cancelled/replaced subscription',
                'razorpay_subscription_id' => $rzpSubId,
            ]);

            return null;
        }

        // Cycle 1: settle initial pending payment cleanly if awaiting webhook
        $pending = SubscriptionPayment::where('razorpay_subscription_id', $rzpSubId)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        if ($pending) {
            $completed = $this->completeOwnerSubscriptionPayment($pending, $method, $paymentId);
            $completed->subscription?->update([
                'ends_at' => $periodEnd,
                'next_billing_at' => $periodEnd,
                'auto_renew' => true,
            ]);
            if ($invoiceId) {
                $completed->update(['razorpay_invoice_id' => $invoiceId]);
            }

            return $completed->fresh();
        }

        // Deduplicate if Razorpay retries the same payment webhook
        $existing = SubscriptionPayment::where('razorpay_payment_id', $paymentId)->first();
        if ($existing) {
            return $existing;
        }

        $plan = $subscription->plan;
        $owner = $subscription->owner;
        $baseAmount = $subscription->billing_cycle === 'yearly'
            ? (float) $plan->yearly_price
            : (float) $plan->monthly_price;
        $gstRate = (bool) setting('gst_enabled', false) ? (float) setting('gst_percentage', 18) : 0.0;
        $expectedTotal = round($baseAmount + round($baseAmount * ($gstRate / 100), 2), 2);
        $chargedTotal = isset($paymentEntity['amount']) && (int) $paymentEntity['amount'] > 0
            ? round(((float) $paymentEntity['amount']) / 100, 2)
            : $expectedTotal;

        if (isset($paymentEntity['amount']) && abs($chargedTotal - $expectedTotal) >= 1.0 && $chargedTotal < $baseAmount) {
            Log::warning('Rejected underpaid Razorpay subscription webhook charge', [
                'razorpay_subscription_id' => $rzpSubId,
                'expected' => $expectedTotal,
                'charged' => $chargedTotal,
            ]);

            return null;
        }

        $gstAmount = max(0, round($chargedTotal - $baseAmount, 2));

        $renewalPayment = DB::transaction(function () use (
            $subscription,
            $owner,
            $plan,
            $rzpSubId,
            $invoiceId,
            $paymentId,
            $method,
            $baseAmount,
            $gstAmount,
            $chargedTotal,
            $periodEnd
        ): SubscriptionPayment {
            $lockedSub = Subscription::where('id', $subscription->id)->lockForUpdate()->firstOrFail();

            $payment = SubscriptionPayment::create([
                'owner_id' => $owner->id,
                'subscription_id' => $lockedSub->id,
                'plan_id' => $plan->id,
                'invoice_number' => $this->nextInvoiceNumber(),
                'transaction_id' => 'TXN-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)),
                'razorpay_subscription_id' => $rzpSubId,
                'razorpay_invoice_id' => $invoiceId,
                'razorpay_payment_id' => $paymentId ?: ('pay_ren_' . Str::upper(Str::random(10))),
                'amount' => $baseAmount,
                'gst_amount' => $gstAmount,
                'total_amount' => $chargedTotal,
                'currency' => 'INR',
                'payment_method' => $method,
                'payment_type' => 'renewal',
                'status' => 'paid',
                'paid_at' => now(),
                'meta' => [
                    'billing_cycle' => $lockedSub->billing_cycle,
                    'auto_renew' => true,
                    'webhook_renewal' => true,
                ],
            ]);

            $lockedSub->update([
                'status' => 'active',
                'auto_renew' => true,
                'amount_paid' => $chargedTotal,
                'starts_at' => $lockedSub->starts_at ?: now(),
                'ends_at' => $periodEnd,
                'next_billing_at' => $periodEnd,
                'cancelled_at' => null,
            ]);

            if ($owner->status === 'pending') {
                $owner->update(['status' => 'active']);
            }

            activity_log(
                'subscription.auto_renewed',
                sprintf(
                    'Auto-renewed %s for %s via Razorpay (%s • ₹%s)',
                    $plan->name,
                    $owner->business_name,
                    $payment->invoice_number,
                    number_format($chargedTotal, 2)
                ),
                $payment,
                $owner->id
            );

            return $payment->fresh(['owner.user', 'subscription.plan', 'plan']);
        });

        $this->mails->sendSubscriptionLifecycle(
            $owner,
            $subscription->fresh('plan'),
            $renewalPayment,
            'renewed'
        );

        return $renewalPayment;
    }

    /**
     * Record auto-renewal payment issue from `subscription.halted` / `subscription.pending` webhook and email Owner.
     */
    public function handleWebhookSubscriptionHalted(array $subscriptionEntity, string $reason = ''): void
    {
        $rzpSubId = (string) ($subscriptionEntity['id'] ?? '');
        if ($rzpSubId === '') {
            return;
        }

        $subscription = Subscription::with(['owner.user', 'plan'])
            ->where('razorpay_subscription_id', $rzpSubId)
            ->first();

        if (! $subscription || ! $subscription->owner) {
            return;
        }

        $subscription->update([
            'notes' => trim(($subscription->notes ? $subscription->notes . ' | ' : '') . ($reason ?: 'Auto-renewal debit halted by Razorpay')),
        ]);

        activity_log(
            'subscription.auto_renew_failed',
            "Auto-renewal payment needs attention for {$subscription->owner->business_name} ({$rzpSubId})",
            $subscription,
            $subscription->owner_id
        );

        $this->mails->sendSubscriptionLifecycle(
            $subscription->owner,
            $subscription->fresh('plan'),
            null,
            'payment_failed'
        );
    }

    /**
     * Cancel auto-renewal on Razorpay (and mark locally) with owner notification email.
     */
    public function cancelRazorpayAutoRenew(Subscription $subscription, bool $cancelAtCycleEnd = true, bool $sendMail = true): Subscription
    {
        $subscription->loadMissing(['owner.user', 'plan']);
        $gateway = $this->getGateway();

        if (
            ! empty($subscription->razorpay_subscription_id)
            && ! str_starts_with($subscription->razorpay_subscription_id, 'sub_test_')
            && $this->isLiveCheckoutConfigured($gateway)
        ) {
            try {
                $response = Http::withBasicAuth($gateway->key_id, $gateway->key_secret)
                    ->timeout(10)
                    ->post('https://api.razorpay.com/v1/subscriptions/' . urlencode($subscription->razorpay_subscription_id) . '/cancel', [
                        'cancel_at_cycle_end' => $cancelAtCycleEnd ? 1 : 0,
                    ]);

                if (! $response->successful() && $response->status() !== 400) {
                    $errorMsg = $response->json('error.description') ?: 'HTTP ' . $response->status();
                    throw ValidationException::withMessages([
                        'subscription' => 'Could not cancel subscription on Razorpay: ' . $errorMsg,
                    ]);
                }
            } catch (ValidationException $e) {
                throw $e;
            } catch (\Throwable $e) {
                Log::warning('Razorpay subscription cancel exception', [
                    'subscription_id' => $subscription->id,
                    'message' => $e->getMessage(),
                ]);

                throw ValidationException::withMessages([
                    'subscription' => 'Unable to reach Razorpay to cancel auto-renewal right now.',
                ]);
            }
        }

        $updates = [
            'auto_renew' => false,
            'cancelled_at' => now(),
            'next_billing_at' => null,
        ];
        if (! $cancelAtCycleEnd) {
            $updates['status'] = 'cancelled';
        }

        $subscription->update($updates);
        $freshSub = $subscription->fresh(['owner.user', 'plan']);

        activity_log(
            'subscription.autorenew_cancelled',
            "Turned off auto-renewal for subscription #{$freshSub->id} ({$freshSub->plan?->name})",
            $freshSub,
            $freshSub->owner_id
        );

        if ($sendMail && $freshSub->owner) {
            $this->mails->sendSubscriptionLifecycle($freshSub->owner, $freshSub, null, 'autorenew_cancelled');
        }

        return $freshSub;
    }

    /**
     * Refresh an existing pending subscription payment with a live Razorpay order if needed.
     */
    public function refreshPendingSubscriptionOrder(SubscriptionPayment $payment): SubscriptionPayment
    {
        if ($payment->status !== 'pending' || ! $this->isLiveCheckoutConfigured()) {
            return $payment;
        }

        // Auto-renewal subscriptions use razorpay_subscription_id instead of an order_id
        if (! empty($payment->razorpay_subscription_id)) {
            return $payment->fresh(['plan', 'subscription']);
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
        $verificationFee = $plan->is_free ? max(0.0, (float) ($plan->verification_fee ?? 0)) : 0.0;
        $isVerificationPayment = $plan->is_free && $verificationFee > 0;

        $amount = $isVerificationPayment
            ? $verificationFee
            : ($billingCycle === 'yearly' ? (float) $plan->yearly_price : (float) $plan->monthly_price);

        $gstRate = (! $isVerificationPayment && (bool) setting('gst_enabled', false)) ? (float) setting('gst_percentage', 18) : 0.0;
        $gstAmount = round($amount * ($gstRate / 100), 2);
        $totalAmount = round($amount + $gstAmount, 2);

        $invoiceNumber = $this->nextInvoiceNumber();

        // Create external Razorpay order OUTSIDE any DB lock/transaction
        $order = $this->createOrder(max(1.0, $totalAmount), $invoiceNumber, [
            'owner_id' => $owner->id,
            'plan' => $plan->slug,
            'type' => $isVerificationPayment ? 'verification' : $paymentType,
            'invoice' => $invoiceNumber,
        ]);

        return DB::transaction(function () use ($owner, $plan, $billingCycle, $paymentType, $isVerificationPayment, $amount, $gstAmount, $totalAmount, $invoiceNumber, $order): SubscriptionPayment {
            $subscription = Subscription::create([
                'owner_id' => $owner->id,
                'plan_id' => $plan->id,
                'billing_cycle' => $billingCycle,
                'status' => 'pending_payment',
                'amount_paid' => 0,
                'notes' => $isVerificationPayment
                    ? "One-time verification fee for {$plan->name}"
                    : (ucfirst($paymentType) . ' to ' . $plan->name . ' (' . ucfirst($billingCycle) . ')'),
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
                'payment_type' => $paymentType,
                'is_verification_fee' => $isVerificationPayment,
                'status' => 'pending',
                'meta' => [
                    'base_registration_price' => (float) $plan->base_registration_price,
                    'services_addon_price' => (float) $plan->services_addon_price,
                    'analytics_leads_addon_price' => (float) $plan->analytics_leads_addon_price,
                    'verification_fee' => $isVerificationPayment ? $amount : 0.0,
                    'billing_cycle' => $billingCycle,
                ],
            ]);
        });
    }

    protected function nextInvoiceNumber(): string
    {
        do {
            $invoice = 'INV-' . now()->format('Y') . '-' . Str::upper(Str::random(8));
        } while (SubscriptionPayment::where('invoice_number', $invoice)->exists());

        return $invoice;
    }
}
