<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\BookingPayment;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Booking\BookingService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        $paymentEntity = (array) data_get($payload, 'payload.payment.entity', []);
        $orderEntity = (array) data_get($payload, 'payload.order.entity', []);
        $subscriptionEntity = (array) data_get($payload, 'payload.subscription.entity', []);

        // 1. Handle Razorpay Recurring Subscriptions Auto-Renewal Webhooks
        if (str_starts_with($event, 'subscription.')) {
            $subId = (string) ($subscriptionEntity['id'] ?? $paymentEntity['subscription_id'] ?? '');

            if (in_array($event, ['subscription.charged', 'subscription.activated', 'subscription.authenticated'], true)) {
                $paymentService->handleWebhookSubscriptionCharged($subscriptionEntity, $paymentEntity);
            } elseif (in_array($event, ['subscription.halted', 'subscription.pending'], true)) {
                $reason = (string) ($paymentEntity['error_description'] ?? 'Auto-renewal charge needs attention');
                $paymentService->handleWebhookSubscriptionHalted($subscriptionEntity, $reason);
            } elseif (in_array($event, ['subscription.cancelled', 'subscription.completed'], true) && $subId !== '') {
                $sub = Subscription::where('razorpay_subscription_id', $subId)->first();
                if ($sub) {
                    $paymentService->cancelRazorpayAutoRenew(
                        $sub,
                        $event === 'subscription.cancelled' ? false : true,
                        true
                    );
                }
            }

            return response()->json(['status' => 'ok', 'event' => $event]);
        }

        // 2. Handle Standard One-Time Razorpay Orders & Booking Payments
        $orderId = $paymentEntity['order_id'] ?? $orderEntity['id'] ?? null;
        $paymentId = $paymentEntity['id'] ?? null;
        $rzpMethod = $paymentEntity['method'] ?? null;

        if (! $orderId) {
            return response()->json(['status' => 'ignored', 'event' => $event]);
        }

        if (in_array($event, ['payment.captured', 'order.paid'], true)) {
            $subPayment = SubscriptionPayment::where('razorpay_order_id', $orderId)->first();
            if ($subPayment && $subPayment->status !== 'paid') {
                $paymentService->completeOwnerSubscriptionPayment(
                    $subPayment,
                    $paymentService->mapRazorpayMethod($rzpMethod),
                    $paymentId
                );
            }

            $bookingPayment = BookingPayment::where('gateway_order_id', $orderId)->first();
            if ($bookingPayment && $bookingPayment->status !== 'paid') {
                $bookingService->confirmPaidGatewayOrderFromWebhook(
                    $bookingPayment,
                    $paymentId,
                    $rzpMethod
                );
            }
        } elseif ($event === 'payment.failed') {
            $reason = (string) ($paymentEntity['error_description'] ?? $paymentEntity['error_reason'] ?? 'Payment failed at Razorpay');

            $subPayment = SubscriptionPayment::where('razorpay_order_id', $orderId)->first();
            if ($subPayment && $subPayment->status === 'pending') {
                $subPayment->update([
                    'status' => 'failed',
                    'failure_reason' => $reason,
                ]);
            }

            $bookingPayment = BookingPayment::where('gateway_order_id', $orderId)->first();
            if ($bookingPayment && $bookingPayment->status === 'pending') {
                $bookingPayment->update([
                    'status' => 'failed',
                    'failure_reason' => $reason,
                ]);
            }
        }

        return response()->json(['status' => 'ok', 'event' => $event]);
    }
}
