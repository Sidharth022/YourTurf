<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\WalletService;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    use HandlesOwnerContext;

    public function index(): View
    {
        $owner = $this->owner()->load('user');
        $plan = owner_active_plan($owner);

        $pendingBalance = $owner->pendingBalance();
        $availableBalance = $owner->availableBalance();
        $totalCredited = $owner->totalCreditedEarnings();
        $totalWithdrawn = $owner->totalWithdrawn();
        $pendingWithdrawalsTotal = (float) $owner->withdrawals()->where('status', 'pending')->sum('amount');

        $transactions = $owner->walletTransactions()
            ->with(['booking:id,booking_reference,booking_date', 'withdrawal:id,withdrawal_reference'])
            ->paginate(15, ['*'], 'tx_page')
            ->withQueryString();

        $withdrawals = $owner->withdrawals()
            ->paginate(10, ['*'], 'wdl_page')
            ->withQueryString();

        return view('owner.wallet.index', compact(
            'owner',
            'plan',
            'pendingBalance',
            'availableBalance',
            'totalCredited',
            'totalWithdrawn',
            'pendingWithdrawalsTotal',
            'transactions',
            'withdrawals'
        ));
    }

    public function updatePayoutDetails(Request $request): RedirectResponse
    {
        $owner = $this->owner();

        $validated = $request->validate([
            'bank_account_holder' => ['required', 'string', 'max:150'],
            'bank_account_number' => ['required', 'string', 'min:6', 'max:30', 'regex:/^[0-9A-Za-z-]+$/'],
            'bank_ifsc' => ['required', 'string', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'pan_number' => ['required', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'],
            'upi_id' => ['nullable', 'string', 'max:120'],
        ], [
            'bank_ifsc.regex' => 'Enter a valid 11-character IFSC code (e.g. HDFC0001234).',
            'pan_number.regex' => 'Enter a valid 10-character PAN number (e.g. ABCDE1234F).',
        ]);

        $owner->update([
            'bank_account_holder' => trim($validated['bank_account_holder']),
            'bank_account_number' => trim($validated['bank_account_number']),
            'bank_ifsc' => strtoupper(trim($validated['bank_ifsc'])),
            'pan_number' => strtoupper(trim($validated['pan_number'])),
            'upi_id' => ! empty($validated['upi_id']) ? trim((string) $validated['upi_id']) : null,
            'kyc_status' => $owner->kyc_status === 'flagged' ? 'flagged' : 'verified',
            'kyc_verified_at' => $owner->kyc_verified_at ?: now(),
        ]);

        activity_log('wallet.payout_details_updated', "Updated bank & PAN payout details ({$owner->maskedBankAccount()})", $owner, $owner->id);

        return redirect()->route('owner.wallet.index')
            ->with('success', 'Bank & PAN payout details saved cleanly.');
    }

    public function withdraw(Request $request, WalletService $walletService): RedirectResponse
    {
        $owner = $this->owner();

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:' . WalletService::MIN_WITHDRAWAL_AMOUNT, 'max:5000000'],
            'owner_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $withdrawal = $walletService->requestWithdrawal(
            $owner,
            (float) $validated['amount'],
            $validated['owner_notes'] ?? null
        );

        return redirect()->route('owner.wallet.index')
            ->with('success', "Withdrawal request {$withdrawal->withdrawal_reference} for ₹" . number_format((float) $withdrawal->amount, 2) . ' submitted for payout!');
    }
}
