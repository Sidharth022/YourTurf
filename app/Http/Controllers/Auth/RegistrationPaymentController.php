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

        // Allow owner to switch plan before paying
        if ($request->filled('plan_id')) {
            $chosenPlan = Plan::where('is_active', true)->find($request->integer('plan_id'));
            $cycle = in_array($request->string('billing_cycle')->toString(), ['monthly', 'yearly'], true)
                ? $request->string('billing_cycle')->toString()
                : 'monthly';

            if ($chosenPlan && (! $pendingPayment || $pendingPayment->plan_id !== $chosenPlan->id || $pendingPayment->subscription?->billing_cycle !== $cycle)) {
                if ($pendingPayment) {
<<<<<<< HEAD
                    $pendingPayment->update(['status' => 'failed']);
=======
                    $pendingPayment->update(['status' => 'failed', 'failure_reason' => 'Switched plan before payment']);
>>>>>>> b3fb39d (Changes)
                    $pendingPayment->subscription?->update(['status' => 'cancelled']);
                }
                $pendingPayment = $paymentService->initiateOwnerRegistrationCheckout($owner, $chosenPlan, $cycle);
            }
        }

        if (! $pendingPayment && $plans->isNotEmpty()) {
            $pendingPayment = $paymentService->initiateOwnerRegistrationCheckout($owner, $plans->first(), 'monthly');
        }

<<<<<<< HEAD
        $gateway = $paymentService->getGateway();

        return view('auth.owner-checkout', compact('owner', 'plans', 'pendingPayment', 'gateway'));
=======
        if ($pendingPayment) {
            $pendingPayment = $paymentService->refreshPendingSubscriptionOrder($pendingPayment);
        }

        $gateway = $paymentService->getGateway();
        $hasRazorpayCheckout = $paymentService->isLiveCheckoutConfigured($gateway);

        return view('auth.owner-checkout', compact('owner', 'plans', 'pendingPayment', 'gateway', 'hasRazorpayCheckout'));
>>>>>>> b3fb39d (Changes)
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
<<<<<<< HEAD
=======
            'razorpay_order_id' => ['nullable', 'string', 'max:120'],
>>>>>>> b3fb39d (Changes)
            'razorpay_payment_id' => ['nullable', 'string', 'max:120'],
            'razorpay_signature' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = SubscriptionPayment::where('owner_id', $owner->id)
            ->where('id', $validated['payment_id'])
            ->where('status', 'pending')
            ->firstOrFail();

<<<<<<< HEAD
        if (! empty($validated['razorpay_payment_id']) && ! empty($validated['razorpay_signature'])) {
            $isValid = $paymentService->verifySignature(
                (string) $payment->razorpay_order_id,
                $validated['razorpay_payment_id'],
                $validated['razorpay_signature']
            );

            if (! $isValid) {
                return back()->with('error', 'Payment signature verification failed. Please retry.');
            }
=======
        $requiresLiveSignature = $paymentService->isLiveCheckoutConfigured()
            && ! str_starts_with((string) $payment->razorpay_order_id, 'order_test_');

        if ($requiresLiveSignature) {
            if (empty($validated['razorpay_payment_id']) || empty($validated['razorpay_signature'])) {
                return back()->with('error', 'Please complete the Razorpay checkout popup to verify your payment.');
            }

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

            $rzpPayment = $paymentService->ensurePaymentCaptured(
                $validated['razorpay_payment_id'],
                (int) round((float) $payment->total_amount * 100)
            );
            $resolvedMethod = $paymentService->mapRazorpayMethod(
                $rzpPayment['method'] ?? null,
                $validated['payment_method']
            );
        } else {
            if (! empty($validated['razorpay_payment_id']) && ! empty($validated['razorpay_signature'])) {
                if (! $paymentService->verifySignature(
                    (string) $payment->razorpay_order_id,
                    $validated['razorpay_payment_id'],
                    $validated['razorpay_signature']
                )) {
                    return back()->with('error', 'Payment signature verification failed. Please retry.');
                }
            }
            $resolvedMethod = $validated['payment_method'];
>>>>>>> b3fb39d (Changes)
        }

        $paymentService->completeOwnerSubscriptionPayment(
            $payment,
<<<<<<< HEAD
            $validated['payment_method'],
            $validated['razorpay_payment_id'] ?? null
=======
            $resolvedMethod,
            $validated['razorpay_payment_id'] ?? null,
            $validated['razorpay_signature'] ?? null
>>>>>>> b3fb39d (Changes)
        );

        return redirect()->route('owner.dashboard')
            ->with('success', 'Payment successful (' . format_currency($payment->total_amount) . ')! Your Turf Owner portal is now active.');
    }
}
