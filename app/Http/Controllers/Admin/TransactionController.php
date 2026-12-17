<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingRefund;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Services\Booking\BookingService;
use Illuminate\Http\RedirectResponse;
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
            'failed_refunds_count' => BookingRefund::whereIn('status', ['failed', 'pending'])->count(),
        ];

        $refunds = BookingRefund::with(['booking:id,booking_reference,turf_id', 'owner:id,business_name', 'user:id,name,email'])
            ->orderByRaw("CASE WHEN status = 'failed' THEN 0 WHEN status = 'pending' THEN 1 ELSE 2 END")
            ->latest('id')
            ->take(25)
            ->get();

        return view('admin.transactions.index', compact('payments', 'plans', 'summary', 'refunds'));
    }

    public function show(SubscriptionPayment $payment): View
    {
        $payment->load(['owner.user', 'plan', 'subscription']);

        return view('admin.transactions.receipt', compact('payment'));
    }

    public function retryRefund(BookingRefund $refund, BookingService $bookingService): RedirectResponse
    {
        $updated = $bookingService->retryBookingRefund($refund);

        if ($updated->status === 'processed') {
            return back()->with('success', "Refund {$updated->refund_reference} succeeded ({$updated->gateway_refund_id}).");
        }

        $err = (string) (data_get($updated->meta, 'error') ?: 'Gateway rejected refund retry.');

        return back()->with('error', "Refund {$updated->refund_reference} still failed: {$err}");
    }
}
