<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $query = SubscriptionPayment::with(['owner', 'plan'])->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhere('razorpay_payment_id', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($oq) => $oq->where('business_name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('plan_id') && $request->plan_id !== 'all') {
            $query->where('plan_id', $request->plan_id);
        }

        $payments = $query->paginate(15)->withQueryString();
        $plans = Plan::orderBy('sort_order')->get();

        $summary = [
            'total_paid' => (float) SubscriptionPayment::where('status', 'paid')->sum('total_amount'),
            'pending_amount' => (float) SubscriptionPayment::where('status', 'pending')->sum('total_amount'),
            'paid_count' => SubscriptionPayment::where('status', 'paid')->count(),
            'failed_count' => SubscriptionPayment::where('status', 'failed')->count(),
        ];

        return view('admin.transactions.index', compact('payments', 'plans', 'summary'));
    }

    public function show(SubscriptionPayment $payment): View
    {
        $payment->load(['owner.user', 'plan', 'subscription']);

        return view('admin.transactions.receipt', compact('payment'));
    }
}
