<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\BookingPayment;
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
