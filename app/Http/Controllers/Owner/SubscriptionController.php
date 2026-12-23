<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\PaymentService;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    use HandlesOwnerContext;

    public function index(PaymentService $paymentService): View
    {
        $owner = $this->owner();
        $activeSubscription = $owner->activeSubscription();
        $currentPlan = $activeSubscription?->plan;

        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('monthly_price')
            ->get();

        $payments = $owner->subscriptionPayments()
            ->with('plan')
            ->latest('id')
            ->paginate(12);

        $usage = [
            'turfs' => $owner->turfs()->count(),
            'grounds' => $owner->grounds()->count(),
            'services' => $owner->services()->count(),
            'staff' => $owner->staffMembers()->count(),
        ];

        $gateway = $paymentService->getGateway();
        $hasRazorpayCheckout = $paymentService->isLiveCheckoutConfigured($gateway);

        return view('owner.subscription.index', compact(
            'owner',
            'activeSubscription',
            'currentPlan',
            'plans',
            'payments',
            'usage',
            'gateway',
            'hasRazorpayCheckout'
        ));
    }

    /**
     * Create a pending Razorpay Order or Auto-Renew Subscription via AJAX before opening Checkout modal.
     */
    public function createOrder(Request $request, PaymentService $paymentService): JsonResponse
    {
        $owner = $this->owner();

        $validated = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'auto_renew' => ['nullable', 'boolean'],
        ]);

        $autoRenew = $request->boolean('auto_renew', false);
        $plan = Plan::where('is_active', true)->findOrFail($validated['plan_id']);

        if ($plan->is_free && ($owner->verification_fee_paid || (float) $plan->verification_fee <= 0)) {
            $paymentService->activateFreePlanDirectly($owner, $plan);
            session()->flash('success', "Switched to {$plan->name} (Commission model active).");

            return response()->json([
                'ok' => true,
                'activated' => true,
                'redirect_url' => route('owner.subscription.index'),
            ]);
        }

        $pendingPayment = $paymentService->initiateOwnerPlanChangeCheckout(
            $owner,
            $plan,
            $validated['billing_cycle'],
            $autoRenew
        );
        $gateway = $paymentService->getGateway();
        $isSubscriptionMode = $autoRenew && ! empty($pendingPayment->razorpay_subscription_id);

        return response()->json([
            'ok' => true,
            'mode' => $isSubscriptionMode ? 'subscription' : 'order',
            'auto_renew' => $isSubscriptionMode,
            'payment_id' => $pendingPayment->id,
            'order_id' => $isSubscriptionMode ? null : $pendingPayment->razorpay_order_id,
            'subscription_id' => $isSubscriptionMode ? $pendingPayment->razorpay_subscription_id : null,
            'key_id' => $gateway->key_id,
            'amount_paise' => (int) round((float) $pendingPayment->total_amount * 100),
            'currency' => 'INR',
            'name' => setting('site_name', 'YourTurf'),
            'description' => "{$plan->name} (" . ucfirst($validated['billing_cycle']) . ($isSubscriptionMode ? ' • Auto-Renew' : '') . " • {$pendingPayment->invoice_number})",
            'prefill' => [
                'name' => Auth::user()?->name ?? $owner->business_name,
                'email' => Auth::user()?->email ?? $owner->email,
                'contact' => Auth::user()?->phone ?? $owner->phone ?? '',
            ],
        ]);
    }

    /**
     * Verify HMAC-SHA256 Razorpay signature (Order or Subscription) and activate the plan.
     */
    public function verify(Request $request, PaymentService $paymentService): JsonResponse
    {
        $owner = $this->owner();

        $validated = $request->validate([
            'payment_id' => ['required', 'exists:subscription_payments,id'],
            'razorpay_order_id' => ['nullable', 'string', 'max:120'],
            'razorpay_subscription_id' => ['nullable', 'string', 'max:120'],
            'razorpay_payment_id' => ['required', 'string', 'max:120'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
            'payment_method' => ['nullable', 'in:razorpay_upi,razorpay_card,razorpay_netbanking'],
        ]);

        $pendingPayment = SubscriptionPayment::with(['plan', 'subscription'])
            ->where('owner_id', $owner->id)
            ->where('id', $validated['payment_id'])
            ->firstOrFail();

        $isSubFlow = ! empty($pendingPayment->razorpay_subscription_id);

        if ($isSubFlow) {
            if (empty($validated['razorpay_subscription_id']) || $validated['razorpay_subscription_id'] !== $pendingPayment->razorpay_subscription_id) {
                return response()->json(['ok' => false, 'message' => 'Razorpay subscription ID mismatch.'], 422);
            }

            if (! $paymentService->verifySubscriptionSignature(
                $validated['razorpay_payment_id'],
                $validated['razorpay_subscription_id'],
                $validated['razorpay_signature']
            )) {
                $pendingPayment->update(['status' => 'failed', 'failure_reason' => 'Subscription signature verification failed']);

                return response()->json(['ok' => false, 'message' => 'Razorpay subscription signature verification failed.'], 422);
            }
        } else {
            if (empty($validated['razorpay_order_id']) || $validated['razorpay_order_id'] !== $pendingPayment->razorpay_order_id) {
                return response()->json(['ok' => false, 'message' => 'Razorpay order ID mismatch.'], 422);
            }

            if (! $paymentService->verifySignature(
                (string) $pendingPayment->razorpay_order_id,
                $validated['razorpay_payment_id'],
                $validated['razorpay_signature']
            )) {
                $pendingPayment->update(['status' => 'failed', 'failure_reason' => 'Signature verification failed']);

                return response()->json(['ok' => false, 'message' => 'Razorpay signature verification failed.'], 422);
            }
        }

        $rzpData = $paymentService->ensurePaymentCaptured(
            $validated['razorpay_payment_id'],
            (int) round((float) $pendingPayment->total_amount * 100)
        );
        $method = $paymentService->mapRazorpayMethod(
            $rzpData['method'] ?? null,
            $validated['payment_method'] ?? 'razorpay_upi'
        );

        $completed = $paymentService->completeOwnerSubscriptionPayment(
            $pendingPayment,
            $method,
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature']
        );

        $planName = $completed->plan?->name ?? 'Plan';
        session()->flash('success', "Subscription updated to {$planName}! Invoice {$completed->invoice_number} paid.");

        return response()->json([
            'ok' => true,
            'redirect_url' => route('owner.subscription.index'),
            'invoice_number' => $completed->invoice_number,
        ]);
    }

    /**
     * Cancel future auto-renewal billing on Razorpay while keeping access active until cycle end.
     */
    public function cancelAutoRenew(Subscription $subscription, PaymentService $paymentService): RedirectResponse
    {
        $owner = $this->owner();
        abort_unless((int) $subscription->owner_id === (int) $owner->id, 403);

        $paymentService->cancelRazorpayAutoRenew($subscription, true);

        return back()->with('success', 'Auto-renewal has been cancelled. Your current plan stays active until ' . ($subscription->ends_at?->format('d M Y') ?? 'cycle end') . '.');
    }

    public function checkout(Request $request, PaymentService $paymentService): RedirectResponse
    {
        $owner = $this->owner();

        $validated = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'payment_method' => ['nullable', 'in:razorpay_upi,razorpay_card,razorpay_netbanking'],
        ]);

        if ($paymentService->isLiveCheckoutConfigured()) {
            return back()->with('error', 'Please complete payment through the Razorpay Checkout popup.');
        }

        $plan = Plan::where('is_active', true)->findOrFail($validated['plan_id']);

        if ($plan->is_free && ($owner->verification_fee_paid || (float) $plan->verification_fee <= 0)) {
            $paymentService->activateFreePlanDirectly($owner, $plan);

            return redirect()->route('owner.subscription.index')
                ->with('success', "Switched to {$plan->name} (Commission model active).");
        }

        $payment = $paymentService->switchOrUpgradeOwnerSubscription(
            $owner,
            $plan,
            $validated['billing_cycle'],
            $validated['payment_method'] ?? 'razorpay_upi'
        );

        return redirect()->route('owner.subscription.index')
            ->with('success', "Subscription updated to {$plan->name}! Invoice {$payment->invoice_number} paid.");
    }

    public function receipt(SubscriptionPayment $payment): View
    {
        $this->authorizeOwnerRecord($payment);
        $payment->load(['owner.user', 'plan', 'subscription']);

        return view('owner.subscription.receipt', compact('payment'));
    }
}
