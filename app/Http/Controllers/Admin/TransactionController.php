<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingPayment;
use App\Models\BookingRefund;
use App\Models\OwnerWalletTransaction;
use App\Models\SubscriptionPayment;
use App\Services\Booking\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $query = BookingPayment::with(['booking.turf', 'booking.owner'])->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('gateway_payment_id', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn ($bq) => $bq->where('booking_reference', 'like', "%{$search}%"))
                    ->orWhereHas('booking.owner', fn ($oq) => $oq->where('business_name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $bookingPayments = $query->paginate(15)->withQueryString();

        $summary = [
            'booking_paid_total' => (float) BookingPayment::where('status', 'paid')->sum('amount'),
            'commission_earned' => (float) OwnerWalletTransaction::where('type', 'credit_booking')->sum('commission_amount'),
            'refunds_processed_total' => (float) BookingRefund::where('status', 'processed')->sum('amount'),
            'failed_refunds_count' => BookingRefund::whereIn('status', ['failed', 'pending'])->count(),
        ];

        $refunds = BookingRefund::with(['booking:id,booking_reference,turf_id', 'owner:id,business_name', 'user:id,name,email'])
            ->orderByRaw("CASE WHEN status = 'failed' THEN 0 WHEN status = 'pending' THEN 1 ELSE 2 END")
            ->latest('id')
            ->take(25)
            ->get();

        return view('admin.transactions.index', compact('bookingPayments', 'summary', 'refunds'));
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
