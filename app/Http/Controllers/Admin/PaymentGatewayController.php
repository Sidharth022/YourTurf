<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePaymentGatewayRequest;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentGatewayController extends Controller
{
    public function edit(PaymentService $paymentService): View
    {
        $gateway = $paymentService->getGateway();
        $webhookUrl = url('/webhooks/razorpay');

        return view('admin.payment-gateway.edit', compact('gateway', 'webhookUrl'));
    }

    public function update(UpdatePaymentGatewayRequest $request, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validated();
        $gateway = $paymentService->getGateway();

        $data = [
            'key_id' => $validated['key_id'],
            'mode' => $validated['mode'],
            'is_active' => $request->boolean('is_active'),
        ];

        // Preserve existing encrypted secrets unless the admin enters a new secret value
        if (! empty($validated['key_secret'])) {
            $data['key_secret'] = $validated['key_secret'];
        }
        if (! empty($validated['webhook_secret'])) {
            $data['webhook_secret'] = $validated['webhook_secret'];
        }

        $gateway->update($data);

        activity_log('admin.gateway.updated', 'Updated Razorpay platform gateway (' . strtoupper($gateway->mode) . ' mode)', $gateway);

        return back()->with('success', 'Payment gateway configuration saved securely.');
    }

    public function test(PaymentService $paymentService): RedirectResponse
    {
        $gateway = $paymentService->getGateway();
        $result = $paymentService->testGatewayConnection($gateway);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
