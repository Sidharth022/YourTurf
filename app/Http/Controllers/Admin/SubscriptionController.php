<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignSubscriptionRequest;
use App\Models\Owner;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Subscription::with(['owner.user', 'plan', 'assignedByUser'])->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->whereHas('owner', function ($q) use ($search) {
                $q->where('business_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('plan_id') && $request->plan_id !== 'all') {
            $query->where('plan_id', $request->plan_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $subscriptions = $query->paginate(12)->withQueryString();
        $owners = Owner::with('user')->orderBy('business_name')->get();
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();

        return view('admin.subscriptions.index', compact('subscriptions', 'owners', 'plans'));
    }

    public function store(AssignSubscriptionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $owner = Owner::findOrFail($validated['owner_id']);
        $plan = Plan::findOrFail($validated['plan_id']);

        DB::transaction(function () use ($validated, $owner, $plan, $request): void {
            // Cancel prior active/pending subscriptions for clean single-active-plan state
            Subscription::where('owner_id', $owner->id)
                ->whereIn('status', ['active', 'trialing', 'pending_payment'])
                ->update(['status' => 'cancelled']);

            $startsAt = Carbon::parse($validated['starts_at']);
            $endsAt = $validated['billing_cycle'] === 'yearly'
                ? $startsAt->copy()->addYear()
                : $startsAt->copy()->addMonth();

            $amount = $validated['billing_cycle'] === 'yearly'
                ? (float) $plan->yearly_price
                : (float) $plan->monthly_price;

            $subscription = Subscription::create([
                'owner_id' => $owner->id,
                'plan_id' => $plan->id,
                'billing_cycle' => $validated['billing_cycle'],
                'status' => $validated['status'],
                'amount_paid' => $request->boolean('record_payment') ? $amount : 0,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'trial_ends_at' => $validated['status'] === 'trialing'
                    ? $startsAt->copy()->addDays(max(7, (int) $plan->trial_days))
                    : null,
                'assigned_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($validated['status'] === 'active' || $validated['status'] === 'trialing') {
                $owner->update(['status' => 'active']);
            }

            if ($request->boolean('record_payment')) {
                $invoiceNumber = 'INV-' . now()->format('Y') . '-' . str_pad((string) (SubscriptionPayment::count() + 1001), 4, '0', STR_PAD_LEFT);
                SubscriptionPayment::create([
                    'owner_id' => $owner->id,
                    'subscription_id' => $subscription->id,
                    'plan_id' => $plan->id,
                    'invoice_number' => $invoiceNumber,
                    'transaction_id' => 'ADM-' . Str::upper(Str::random(8)),
                    'amount' => $amount,
                    'gst_amount' => 0,
                    'total_amount' => $amount,
                    'currency' => 'INR',
                    'payment_method' => 'admin_manual',
                    'payment_type' => 'manual',
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);
            }
        });

        activity_log('admin.subscription.assigned', "Assigned plan {$plan->name} to {$owner->business_name}", $owner, $owner->id);

        return redirect()->route('admin.subscriptions.index')
            ->with('success', "Subscription ({$plan->name}) updated for {$owner->business_name}.");
    }

    public function cancel(Subscription $subscription, PaymentService $paymentService): RedirectResponse
    {
        if ($subscription->razorpay_subscription_id || $subscription->auto_renew) {
            $paymentService->cancelRazorpayAutoRenew($subscription, false);
        } else {
            $subscription->update(['status' => 'cancelled']);
        }

        activity_log('admin.subscription.cancelled', "Cancelled subscription #{$subscription->id}", $subscription, $subscription->owner_id);

        return back()->with('success', 'Subscription cancelled.');
    }
}
