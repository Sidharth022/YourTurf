<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\BookingPayment;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\WebhookEvent;
use App\Services\Booking\BookingService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class RazorpayWebhookController extends Controller
{
    public function handle(
        Request $request,
        PaymentService $paymentService,
        BookingService $bookingService
    ): JsonResponse {
        $gateway = $paymentService->getGateway();
        if (empty($gateway->webhook_secret)) {
            return response()->json([
                'status' => 'ignored',
                'message' => 'Webhook secret not configured.',
            ], 400);
        }

        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (! $paymentService->verifyWebhookSignature($rawBody, $signature)) {
            return response()->json(['status' => 'invalid_signature'], 401);
        }

        $payload = json_decode($rawBody, true) ?: [];
        $event = (string) ($payload['event'] ?? '');
        $eventId = trim((string) $request->header('X-Razorpay-Event-Id', '')) ?: null;
        $payloadHash = hash('sha256', $rawBody);

        // Deduplicate only events that ALREADY finished processing cleanly
        $alreadyProcessed = WebhookEvent::query()
            ->where('status', 'processed')
            ->where(function ($q) use ($payloadHash, $eventId) {
                $q->where('payload_hash', $payloadHash)
                    ->when($eventId, fn ($sub) => $sub->orWhere('event_id', $eventId));
            })
            ->exists();

        if ($alreadyProcessed) {
            return response()->json(['status' => 'ok', 'duplicate' => true, 'event' => $event]);
        }

        try {
            $paymentEntity = (array) data_get($payload, 'payload.payment.entity', []);
            $orderEntity = (array) data_get($payload, 'payload.order.entity', []);
            $subscriptionEntity = (array) data_get($payload, 'payload.subscription.entity', []);

            // 1. Handle Razorpay Recurring Subscriptions Webhooks
            if (str_starts_with($event, 'subscription.')) {
                $subId = (string) ($subscriptionEntity['id'] ?? $paymentEntity['subscription_id'] ?? '');

                if ($event === 'subscription.charged') {
                    $paymentService->handleWebhookSubscriptionCharged($subscriptionEntity, $paymentEntity);
                } elseif (in_array($event, ['subscription.activated', 'subscription.authenticated'], true) && $subId !== '') {
                    $sub = Subscription::where('razorpay_subscription_id', $subId)->first();
                    if ($sub && ! empty($subscriptionEntity['current_end']) && $sub->status === 'active') {
                        $nextEnd = Carbon::createFromTimestamp((int) $subscriptionEntity['current_end']);
                        $sub->update([
                            'ends_at' => $nextEnd,
                            'next_billing_at' => $sub->auto_renew ? $nextEnd : null,
                        ]);
                    }
                } elseif (in_array($event, ['subscription.halted', 'subscription.pending'], true)) {
                    $reason = (string) ($paymentEntity['error_description'] ?? 'Auto-renewal charge needs attention');
                    $paymentService->handleWebhookSubscriptionHalted($subscriptionEntity, $reason);
                } elseif (in_array($event, ['subscription.cancelled', 'subscription.completed'], true) && $subId !== '') {
                    $sub = Subscription::where('razorpay_subscription_id', $subId)->first();
                    if ($sub) {
                        $paymentService->cancelRazorpayAutoRenew(
                            $sub,
                            $event !== 'subscription.cancelled',
                            true
                        );
                    }
                }

                $this->recordWebhookOutcome($eventId, $event, $payloadHash, 'processed');

                return response()->json(['status' => 'ok', 'event' => $event]);
            }

            // 2. Handle Standard One-Time Razorpay Orders & Booking Payments
            $orderId = $paymentEntity['order_id'] ?? $orderEntity['id'] ?? null;
            $paymentId = $paymentEntity['id'] ?? null;
            $rzpMethod = $paymentEntity['method'] ?? null;
            $amountPaise = isset($paymentEntity['amount']) ? (int) $paymentEntity['amount'] : null;

            if (! $orderId) {
                $this->recordWebhookOutcome($eventId, $event, $payloadHash, 'ignored');

                return response()->json(['status' => 'ignored', 'event' => $event]);
            }

            if (in_array($event, ['payment.captured', 'order.paid'], true)) {
                $subPayment = SubscriptionPayment::where('razorpay_order_id', $orderId)->first();
                if ($subPayment && $subPayment->status !== 'paid') {
                    $expectedSubPaise = (int) round((float) $subPayment->total_amount * 100);
                    if ($amountPaise === null || abs($amountPaise - $expectedSubPaise) <= 1) {
                        $paymentService->completeOwnerSubscriptionPayment(
                            $subPayment,
                            $paymentService->mapRazorpayMethod($rzpMethod),
                            $paymentId
                        );
                    }
                }

                $bookingPayment = BookingPayment::where('gateway_order_id', $orderId)->first();
                if ($bookingPayment) {
                    $bookingService->confirmPaidGatewayOrderFromWebhook(
                        $bookingPayment,
                        $paymentId,
                        $rzpMethod,
                        $amountPaise
                    );
                }
            } elseif ($event === 'payment.failed') {
                // Keep status as 'pending' so a subsequent retry (e.g. Card after UPI fails) on the SAME order succeeds!
                $reason = (string) ($paymentEntity['error_description'] ?? $paymentEntity['error_reason'] ?? 'Last attempt failed at Razorpay');

                $subPayment = SubscriptionPayment::where('razorpay_order_id', $orderId)->first();
                if ($subPayment && $subPayment->status === 'pending') {
                    $subPayment->update(['failure_reason' => $reason]);
                }

                $bookingPayment = BookingPayment::where('gateway_order_id', $orderId)->first();
                if ($bookingPayment && $bookingPayment->status === 'pending') {
                    $bookingPayment->update(['failure_reason' => $reason]);
                }
            }

            $this->recordWebhookOutcome($eventId, $event, $payloadHash, 'processed');

            return response()->json(['status' => 'ok', 'event' => $event]);
        } catch (Throwable $e) {
            Log::error('Razorpay webhook processing failed', [
                'event' => $event,
                'event_id' => $eventId,
                'message' => $e->getMessage(),
            ]);

            $this->recordWebhookOutcome($eventId, $event, $payloadHash, 'failed');

            return response()->json(['status' => 'error', 'message' => 'Webhook handling failed; retry allowed.'], 500);
        }
    }

    protected function recordWebhookOutcome(?string $eventId, string $eventName, string $payloadHash, string $status): void
    {
        $existing = WebhookEvent::query()
            ->where('payload_hash', $payloadHash)
            ->when($eventId, fn ($q) => $q->orWhere('event_id', $eventId))
            ->first();

        if ($existing) {
            $existing->update([
                'event_id' => $existing->event_id ?: $eventId,
                'event_name' => $eventName ?: $existing->event_name,
                'status' => $status,
                'processed_at' => $status === 'processed' ? now() : null,
            ]);

            return;
        }

        WebhookEvent::create([
            'provider' => 'razorpay',
            'event_id' => $eventId,
            'event_name' => $eventName ?: 'unknown',
            'payload_hash' => $payloadHash,
            'status' => $status,
            'processed_at' => $status === 'processed' ? now() : null,
        ]);
    }
}
