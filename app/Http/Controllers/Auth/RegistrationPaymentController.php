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
                    $pendingPayment->update(['status' => 'failed']);
                    $pendingPayment->subscription?->update(['status' => 'cancelled']);
                }
                $pendingPayment = $paymentService->initiateOwnerRegistrationCheckout($owner, $chosenPlan, $cycle);
            }
        }

        if (! $pendingPayment && $plans->isNotEmpty()) {
            $pendingPayment = $paymentService->initiateOwnerRegistrationCheckout($owner, $plans->first(), 'monthly');
        }

        $gateway = $paymentService->getGateway();

        return view('auth.owner-checkout', compact('owner', 'plans', 'pendingPayment', 'gateway'));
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
            'razorpay_payment_id' => ['nullable', 'string', 'max:120'],
            'razorpay_signature' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = SubscriptionPayment::where('owner_id', $owner->id)
            ->where('id', $validated['payment_id'])
            ->where('status', 'pending')
            ->firstOrFail();

        if (! empty($validated['razorpay_payment_id']) && ! empty($validated['razorpay_signature'])) {
            $isValid = $paymentService->verifySignature(
                (string) $payment->razorpay_order_id,
                $validated['razorpay_payment_id'],
                $validated['razorpay_signature']
            );

            if (! $isValid) {
                return back()->with('error', 'Payment signature verification failed. Please retry.');
            }
        }

        $paymentService->completeOwnerSubscriptionPayment(
            $payment,
            $validated['payment_method'],
            $validated['razorpay_payment_id'] ?? null
        );

        return redirect()->route('owner.dashboard')
            ->with('success', 'Payment successful (' . format_currency($payment->total_amount) . ')! Your Turf Owner portal is now active.');
    }
}
