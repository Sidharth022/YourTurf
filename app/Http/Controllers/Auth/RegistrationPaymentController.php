<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegistrationPaymentController extends Controller
{
    public function show(Request $request, PaymentService $paymentService): View|RedirectResponse
    {
        $user = Auth::user();
        $owner = $user?->owner;

        if (! $owner) {
            return redirect()->route('login');
        }

        if ($owner->status === 'active' && $owner->activeSubscription()) {
            return redirect()->route('owner.dashboard');
        }

        $plans = Plan::where('is_active', true)->orderBy('sort_order')->orderBy('monthly_price')->get();
        $pendingPayment = SubscriptionPayment::with(['plan', 'subscription'])
            ->where('owner_id', $owner->id)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        // Allow owner to switch plan, cycle, or auto-renew mode before paying
        if ($request->filled('plan_id') || $request->has('auto_renew') || $request->filled('billing_cycle')) {
            $chosenPlan = $request->filled('plan_id')
                ? Plan::where('is_active', true)->find($request->integer('plan_id'))
                : ($pendingPayment?->plan ?? $plans->first());
            $cycle = in_array($request->string('billing_cycle')->toString(), ['monthly', 'yearly'], true)
                ? $request->string('billing_cycle')->toString()
                : ($pendingPayment?->subscription?->billing_cycle ?? 'monthly');
            $wantAutoRenew = $request->has('auto_renew')
                ? $request->boolean('auto_renew')
                : (bool) ($pendingPayment?->subscription?->auto_renew ?? false);

            $needsRefresh = $chosenPlan && (
                ! $pendingPayment
                || (int) $pendingPayment->plan_id !== (int) $chosenPlan->id
                || ($pendingPayment->subscription?->billing_cycle ?? 'monthly') !== $cycle
                || (bool) ($pendingPayment->subscription?->auto_renew ?? false) !== $wantAutoRenew
            );

            if ($needsRefresh) {
                if ($pendingPayment) {
                    $pendingPayment->update(['status' => 'failed', 'failure_reason' => 'Switched plan or billing mode before payment']);
                    $pendingPayment->subscription?->update(['status' => 'cancelled', 'auto_renew' => false]);
                }
                $pendingPayment = $paymentService->initiateOwnerRegistrationCheckout($owner, $chosenPlan, $cycle, $wantAutoRenew);
            }
        }

        if (! $pendingPayment && $plans->isNotEmpty()) {
            $chosenPlan = $owner->pending_plan_id
                ? ($plans->firstWhere('id', $owner->pending_plan_id) ?? $plans->first())
                : $plans->first();

            $pendingPayment = $paymentService->initiateOwnerRegistrationCheckout(
                $owner,
                $chosenPlan,
                $owner->pending_billing_cycle ?: 'monthly',
                (bool) $owner->pending_auto_renew
            );
        }

        if ($pendingPayment) {
            $pendingPayment = $paymentService->refreshPendingSubscriptionOrder($pendingPayment);
        }

        $gateway = $paymentService->getGateway();
        $hasRazorpayCheckout = $paymentService->isLiveCheckoutConfigured($gateway);

        return view('auth.owner-checkout', compact('owner', 'plans', 'pendingPayment', 'gateway', 'hasRazorpayCheckout'));
    }

    public function process(Request $request, PaymentService $paymentService): RedirectResponse
    {
        $user = Auth::user();
        $owner = $user?->owner;

        if (! $owner) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'payment_id' => ['required', 'exists:subscription_payments,id'],
            'payment_method' => ['required', 'in:razorpay_upi,razorpay_card,razorpay_netbanking'],
            'razorpay_order_id' => ['nullable', 'string', 'max:120'],
            'razorpay_subscription_id' => ['nullable', 'string', 'max:120'],
            'razorpay_payment_id' => ['nullable', 'string', 'max:120'],
            'razorpay_signature' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = SubscriptionPayment::where('owner_id', $owner->id)
            ->where('id', $validated['payment_id'])
            ->where('status', 'pending')
            ->firstOrFail();

        $isSubFlow = ! empty($payment->razorpay_subscription_id);
        $isSandboxRef = $isSubFlow
            ? str_starts_with((string) $payment->razorpay_subscription_id, 'sub_test_')
            : str_starts_with((string) $payment->razorpay_order_id, 'order_test_');

        if ($isSandboxRef && ! $paymentService->allowDemoSandboxFallback()) {
            return back()->with('error', 'Sandbox test payments are disabled in production.');
        }

        $requiresLiveSignature = app()->environment('production')
            || ($paymentService->isLiveCheckoutConfigured() && ! $isSandboxRef);

        if ($requiresLiveSignature) {
            if (empty($validated['razorpay_payment_id']) || empty($validated['razorpay_signature'])) {
                return back()->with('error', 'Please complete the Razorpay checkout popup to verify your payment.');
            }

            if ($isSubFlow) {
                if (! empty($validated['razorpay_subscription_id']) && $validated['razorpay_subscription_id'] !== $payment->razorpay_subscription_id) {
                    return back()->with('error', 'Razorpay subscription ID mismatch detected. Please retry.');
                }

                if (! $paymentService->verifySubscriptionSignature(
                    $validated['razorpay_payment_id'],
                    (string) $payment->razorpay_subscription_id,
                    $validated['razorpay_signature']
                )) {
                    $payment->update(['failure_reason' => 'Subscription signature verification failed']);

                    return back()->with('error', 'Subscription signature verification failed. Please retry.');
                }
            } else {
                if (! empty($validated['razorpay_order_id']) && $validated['razorpay_order_id'] !== $payment->razorpay_order_id) {
                    return back()->with('error', 'Razorpay order ID mismatch detected. Please retry.');
                }

                if (! $paymentService->verifySignature(
                    (string) $payment->razorpay_order_id,
                    $validated['razorpay_payment_id'],
                    $validated['razorpay_signature']
                )) {
                    $payment->update(['failure_reason' => 'Signature verification failed']);

                    return back()->with('error', 'Payment signature verification failed. Please retry.');
                }
            }

            $rzpPayment = $paymentService->ensurePaymentCaptured(
                $validated['razorpay_payment_id'],
                (int) round((float) $payment->total_amount * 100)
            );
            $resolvedMethod = $paymentService->mapRazorpayMethod(
                $rzpPayment['method'] ?? null,
                $validated['payment_method']
            );
        } else {
            $paymentService->assertCheckoutConfiguredOrThrow();

            if (! empty($validated['razorpay_payment_id']) && ! empty($validated['razorpay_signature'])) {
                $sigValid = $isSubFlow
                    ? $paymentService->verifySubscriptionSignature(
                        $validated['razorpay_payment_id'],
                        (string) $payment->razorpay_subscription_id,
                        $validated['razorpay_signature']
                    )
                    : $paymentService->verifySignature(
                        (string) $payment->razorpay_order_id,
                        $validated['razorpay_payment_id'],
                        $validated['razorpay_signature']
                    );
                if (! $sigValid) {
                    return back()->with('error', 'Payment signature verification failed. Please retry.');
                }
            }
            $resolvedMethod = $validated['payment_method'];
        }

        $paymentService->completeOwnerSubscriptionPayment(
            $payment,
            $resolvedMethod,
            $validated['razorpay_payment_id'] ?? null,
            $validated['razorpay_signature'] ?? null
        );

        return redirect()->route('owner.dashboard')
            ->with('success', 'Payment successful (' . format_currency($payment->total_amount) . ')! Your Turf Owner portal is now active.');
    }
}
