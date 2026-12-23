<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Owner;
use App\Models\OwnerWalletTransaction;
use App\Models\OwnerWithdrawal;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function index(Request $request): View
    {
        $query = OwnerWithdrawal::with(['owner.user', 'processor'])->latest('id');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $withdrawals = $query->paginate(20)->withQueryString();

        $summary = [
            'pending_withdrawals_count' => OwnerWithdrawal::where('status', 'pending')->count(),
            'pending_withdrawals_amount' => (float) OwnerWithdrawal::where('status', 'pending')->sum('amount'),
            'paid_withdrawals_amount' => (float) OwnerWithdrawal::where('status', 'paid')->sum('amount'),
            'commission_earned' => (float) OwnerWalletTransaction::where('type', 'credit_booking')->sum('commission_amount'),
            'convenience_fees' => (float) Booking::whereIn('payment_status', ['paid', 'partially_paid'])->sum('convenience_fee'),
            'pending_wallet_total' => max(0.0, (float) OwnerWalletTransaction::sum('pending_delta')),
            'available_wallet_total' => max(0.0, (float) OwnerWalletTransaction::sum('available_delta')),
        ];

        return view('admin.payouts.index', compact('withdrawals', 'summary'));
    }

    public function markPaid(Request $request, OwnerWithdrawal $withdrawal, WalletService $walletService): RedirectResponse
    {
        $validated = $request->validate([
            'utr_number' => ['required', 'string', 'min:4', 'max:120'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $walletService->markWithdrawalPaid(
            $withdrawal,
            Auth::user(),
            $validated['utr_number'],
            $validated['admin_notes'] ?? null
        );

        return back()->with('success', "Marked {$updated->withdrawal_reference} (₹" . number_format((float) $updated->amount, 2) . ") paid via UTR {$updated->utr_number}.");
    }

    public function reject(Request $request, OwnerWithdrawal $withdrawal, WalletService $walletService): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $updated = $walletService->rejectWithdrawal(
            $withdrawal,
            Auth::user(),
            $validated['admin_notes']
        );

        return back()->with('warning', "Withdrawal {$updated->withdrawal_reference} rejected and funds returned to the owner's available wallet.");
    }

    public function updateKyc(Request $request, Owner $owner): RedirectResponse
    {
        $validated = $request->validate([
            'kyc_status' => ['required', 'in:unverified,verified,flagged'],
            'kyc_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $owner->update([
            'kyc_status' => $validated['kyc_status'],
            'kyc_verified_at' => $validated['kyc_status'] === 'verified' ? now() : null,
            'kyc_notes' => $validated['kyc_notes'] ?? null,
        ]);

        activity_log('admin.owner_kyc_updated', "Updated KYC status for {$owner->business_name} to {$owner->kyc_status}", $owner, $owner->id);

        return back()->with('success', "KYC status for {$owner->business_name} updated to " . ucfirst($owner->kyc_status) . '.');
    }
}
