<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Services\PaymentService;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    use HandlesOwnerContext;

    public function index(): View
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

        return view('owner.subscription.index', compact(
            'owner',
            'activeSubscription',
            'currentPlan',
            'plans',
            'payments',
            'usage'
        ));
    }

    public function checkout(Request $request, PaymentService $paymentService): RedirectResponse
    {
        $owner = $this->owner();

        $validated = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'payment_method' => ['nullable', 'in:razorpay_upi,razorpay_card,razorpay_netbanking'],
        ]);

        $plan = Plan::where('is_active', true)->findOrFail($validated['plan_id']);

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
