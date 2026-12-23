<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\BookingRefund;
use App\Models\Owner;
use App\Models\OwnerWalletTransaction;
use App\Models\OwnerWithdrawal;
use App\Models\Turf;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WalletService
{
    public const MIN_WITHDRAWAL_AMOUNT = 500.0;

    /**
     * Compute customer checkout convenience fee and owner commission for an online booking payment.
     *
     * @return array{
     *     convenience_fee: float,
     *     commission_percent: float,
     *     platform_commission: float,
     *     owner_earning: float,
     *     total_gateway_charge: float
     * }
     */
    /**
     * Platform-wide single commission percentage on online bookings.
     */
    public function platformCommissionPercent(): float
    {
        return max(0.0, min(50.0, (float) setting('platform_commission_percent', 4)));
    }

    /**
     * Player checkout convenience fee on an online gateway charge amount.
     */
    public function calculateConvenienceFee(float $chargeAmount): float
    {
        if ($chargeAmount <= 0) {
            return 0.0;
        }

        $pct = max(0.0, (float) setting('convenience_fee_percent', 2.5));
        $minFee = max(0.0, (float) setting('min_convenience_fee', 25));

        if ($pct <= 0 && $minFee <= 0) {
            return 0.0;
        }

        return round(max($minFee, $chargeAmount * ($pct / 100)), 2);
    }

    /**
     * Single platform commission fee calculated against booking base total.
     */
    public function calculateCommission(float $bookingTotal): float
    {
        if ($bookingTotal <= 0) {
            return 0.0;
        }

        return round($bookingTotal * ($this->platformCommissionPercent() / 100), 2);
    }

    /**
     * Split a booking charge into Gateway Convenience Fee, Single Platform Commission & Owner Earning.
     */
    public function calculateOnlineSplit(
        Turf $turf,
        float $bookingBaseTotal,
        float $chargeTurfAmount,
        float $alreadyChargedCommission = 0.0
    ): array {
        $chargeTurfAmount = max(0.0, round($chargeTurfAmount, 2));
        $bookingBaseTotal = max(0.0, round($bookingBaseTotal, 2));

        $convenienceFee = $this->calculateConvenienceFee($chargeTurfAmount);
        $commissionPercent = $this->platformCommissionPercent();

        $rawBookingCommission = $this->calculateCommission($bookingBaseTotal);
        $remainingCommissionDue = max(0.0, round($rawBookingCommission - $alreadyChargedCommission, 2));
        $platformCommission = min($chargeTurfAmount, $remainingCommissionDue);
        $ownerEarning = max(0.0, round($chargeTurfAmount - $platformCommission, 2));

        return [
            'convenience_fee' => $convenienceFee,
            'commission_percent' => $commissionPercent,
            'platform_commission' => $platformCommission,
            'owner_earning' => $ownerEarning,
            'total_gateway_charge' => round($chargeTurfAmount + $convenienceFee, 2),
        ];
    }

    /**
     * Credit Owner's Pending Payout Wallet once an online Razorpay BookingPayment succeeds (idempotent).
     */
    public function creditBookingPayment(Booking $booking, BookingPayment $payment): ?OwnerWalletTransaction
    {
        if ($payment->status !== 'paid' || str_starts_with((string) $payment->method, 'offline_')) {
            return null;
        }

        return DB::transaction(function () use ($booking, $payment): ?OwnerWalletTransaction {
            $lockedPayment = BookingPayment::where('id', $payment->id)->lockForUpdate()->first();
            $lockedBooking = Booking::with('turf.owner')->where('id', $booking->id)->lockForUpdate()->first();
            if (! $lockedPayment || ! $lockedBooking) {
                return null;
            }

            $existing = OwnerWalletTransaction::where('booking_payment_id', $lockedPayment->id)
                ->where('type', 'credit_booking')
                ->first();

            if ($existing) {
                return $existing;
            }

            $turfPaidPortion = max(0.0, round((float) $lockedPayment->amount - (float) $lockedPayment->convenience_fee, 2));
            if ($turfPaidPortion <= 0) {
                return null;
            }

            $commission = round((float) ($lockedPayment->platform_commission ?? 0), 2);
            $convenienceFee = round((float) ($lockedPayment->convenience_fee ?? 0), 2);
            $ownerEarning = (float) ($lockedPayment->owner_earning ?? 0) > 0 || $commission > 0
                ? round((float) $lockedPayment->owner_earning, 2)
                : max(0.0, round($turfPaidPortion - $commission, 2));

            $alreadyAllocatedCommission = (float) BookingPayment::where('booking_id', $lockedBooking->id)
                ->where('id', '!=', $lockedPayment->id)
                ->where('status', 'paid')
                ->sum('platform_commission');

            if ($lockedPayment->owner_earning <= 0 && $lockedPayment->platform_commission <= 0 && $lockedBooking->turf) {
                $bookingBase = max(0.0, round(
                    (float) $lockedBooking->slots_subtotal
                    + (float) $lockedBooking->addons_total
                    - (float) $lockedBooking->discount_amount
                    + (float) $lockedBooking->tax_amount,
                    2
                ));
                $split = $this->calculateOnlineSplit($lockedBooking->turf, $bookingBase, $turfPaidPortion, $alreadyAllocatedCommission);
                $commission = $split['platform_commission'];
                $ownerEarning = $split['owner_earning'];

                $lockedPayment->update([
                    'platform_commission' => $commission,
                    'owner_earning' => $ownerEarning,
                ]);
            }

            if ($ownerEarning <= 0 && $commission <= 0) {
                return null;
            }

            $matchSettle = $lockedBooking->ends_at?->copy()->addHours(24) ?? now()->addDays(2);
            $tPlusTwo = now()->addDays(2);
            $availableAt = $matchSettle->gt($tPlusTwo) ? $matchSettle : $tPlusTwo;

            $tx = OwnerWalletTransaction::create([
                'reference' => $this->nextRef('WLT'),
                'owner_id' => $lockedBooking->owner_id,
                'booking_id' => $lockedBooking->id,
                'booking_payment_id' => $lockedPayment->id,
                'type' => 'credit_booking',
                'pending_delta' => $ownerEarning,
                'available_delta' => 0,
                'gross_amount' => $turfPaidPortion,
                'commission_amount' => $commission,
                'convenience_fee_amount' => $convenienceFee,
                'available_at' => $availableAt,
                'description' => "Online booking {$lockedBooking->booking_reference}" . ($commission > 0 ? " (after ₹" . number_format($commission, 2) . ' commission)' : ''),
            ]);

            $this->syncBookingTotalsFromPayments($lockedBooking);

            return $tx;
        });
    }

    /**
     * Reverse Owner's wallet credit when an online BookingPayment is refunded (idempotent).
     */
    public function reverseBookingRefund(Booking $booking, BookingRefund $refund): ?OwnerWalletTransaction
    {
        if (! $refund->booking_payment_id || ! in_array($refund->status, ['pending', 'processed'], true)) {
            return null;
        }

        return DB::transaction(function () use ($booking, $refund): ?OwnerWalletTransaction {
            $alreadyReversed = OwnerWalletTransaction::where('booking_refund_id', $refund->id)
                ->where('type', 'debit_refund')
                ->first();

            if ($alreadyReversed) {
                return $alreadyReversed;
            }

            $creditTx = OwnerWalletTransaction::where('booking_payment_id', $refund->booking_payment_id)
                ->where('type', 'credit_booking')
                ->lockForUpdate()
                ->first();

            if (! $creditTx) {
                return null;
            }

            $paymentAmount = max(0.01, (float) ($refund->bookingPayment?->amount ?? $refund->amount));
            $ratio = min(1.0, round((float) $refund->amount / $paymentAmount, 4));
            $clawback = min((float) $creditTx->pending_delta, round((float) $creditTx->pending_delta * $ratio, 2));

            if ($clawback <= 0) {
                return null;
            }

            $isAlreadyReleased = $creditTx->released_at !== null;
            $pendingDelta = $isAlreadyReleased ? 0.0 : -$clawback;
            $availableDelta = $isAlreadyReleased ? -$clawback : 0.0;

            if (! $isAlreadyReleased) {
                $creditTx->update(['released_at' => now()]);
            }

            return OwnerWalletTransaction::create([
                'reference' => $this->nextRef('WREV'),
                'owner_id' => $booking->owner_id,
                'booking_id' => $booking->id,
                'booking_payment_id' => $refund->booking_payment_id,
                'booking_refund_id' => $refund->id,
                'type' => 'debit_refund',
                'pending_delta' => $pendingDelta,
                'available_delta' => $availableDelta,
                'gross_amount' => (float) $refund->amount,
                'commission_amount' => 0,
                'convenience_fee_amount' => 0,
                'description' => "Booking refund reversal ({$refund->refund_reference})",
            ]);
        });
    }

    /**
     * Move matured pending credits into Available Balance once match ended (+24h) AND T+2 passed.
     */
    public function releaseMaturedCredits(): int
    {
        $dueIds = OwnerWalletTransaction::query()
            ->where('type', 'credit_booking')
            ->whereNull('released_at')
            ->whereNotNull('available_at')
            ->where('available_at', '<=', now())
            ->whereHas('booking', fn ($q) => $q->whereIn('status', ['confirmed', 'completed'])
                ->whereIn('payment_status', ['paid', 'partially_paid']))
            ->pluck('id');

        $released = 0;

        foreach ($dueIds as $txId) {
            DB::transaction(function () use ($txId, &$released): void {
                $credit = OwnerWalletTransaction::where('id', $txId)
                    ->whereNull('released_at')
                    ->lockForUpdate()
                    ->first();

                if (! $credit || (float) $credit->pending_delta <= 0) {
                    return;
                }

                $hasRefundDebit = $credit->booking_payment_id
                    && OwnerWalletTransaction::where('booking_payment_id', $credit->booking_payment_id)
                        ->where('type', 'debit_refund')
                        ->exists();

                if ($hasRefundDebit) {
                    $credit->update(['released_at' => now()]);

                    return;
                }

                $amt = round((float) $credit->pending_delta, 2);
                OwnerWalletTransaction::create([
                    'reference' => $this->nextRef('WREL'),
                    'owner_id' => $credit->owner_id,
                    'booking_id' => $credit->booking_id,
                    'booking_payment_id' => $credit->booking_payment_id,
                    'type' => 'release_available',
                    'pending_delta' => -$amt,
                    'available_delta' => $amt,
                    'gross_amount' => $credit->gross_amount,
                    'commission_amount' => $credit->commission_amount,
                    'convenience_fee_amount' => $credit->convenience_fee_amount,
                    'released_at' => now(),
                    'description' => "Settlement unlocked to Available ({$credit->reference})",
                ]);

                $credit->update(['released_at' => now()]);
                $released++;
            });
        }

        return $released;
    }

    /**
     * Request a bank/UPI payout from the Owner's Available Balance.
     *
     * @throws ValidationException
     */
    public function requestWithdrawal(Owner $owner, float $amount, ?string $notes = null): OwnerWithdrawal
    {
        $amount = round($amount, 2);

        if ($amount < self::MIN_WITHDRAWAL_AMOUNT) {
            throw ValidationException::withMessages([
                'amount' => 'Minimum withdrawal amount is ₹' . number_format(self::MIN_WITHDRAWAL_AMOUNT, 0) . '.',
            ]);
        }

        return DB::transaction(function () use ($owner, $amount, $notes): OwnerWithdrawal {
            $lockedOwner = Owner::where('id', $owner->id)->lockForUpdate()->firstOrFail();

            if (! $lockedOwner->payoutReady()) {
                throw ValidationException::withMessages([
                    'amount' => 'Please complete your Bank Account, IFSC, Account Holder Name, and PAN details before requesting a payout.',
                ]);
            }

            $available = $lockedOwner->availableBalance();
            if ($amount > $available) {
                throw ValidationException::withMessages([
                    'amount' => 'Requested amount exceeds available balance (₹' . number_format($available, 2) . ').',
                ]);
            }

            $withdrawal = OwnerWithdrawal::create([
                'withdrawal_reference' => $this->nextRef('WDL'),
                'owner_id' => $lockedOwner->id,
                'amount' => $amount,
                'status' => 'pending',
                'bank_snapshot' => [
                    'holder' => $lockedOwner->bank_account_holder,
                    'account_masked' => $lockedOwner->maskedBankAccount(),
                    'account_last4' => substr((string) $lockedOwner->bank_account_number, -4),
                    'ifsc' => strtoupper((string) $lockedOwner->bank_ifsc),
                    'pan' => strtoupper((string) $lockedOwner->pan_number),
                    'upi_id' => $lockedOwner->upi_id,
                ],
                'owner_notes' => $notes,
            ]);

            OwnerWalletTransaction::create([
                'reference' => $this->nextRef('WPAY'),
                'owner_id' => $lockedOwner->id,
                'withdrawal_id' => $withdrawal->id,
                'type' => 'debit_withdrawal',
                'pending_delta' => 0,
                'available_delta' => -$amount,
                'gross_amount' => $amount,
                'description' => "Withdrawal requested ({$withdrawal->withdrawal_reference})",
            ]);

            activity_log(
                'wallet.withdrawal_requested',
                "Requested ₹" . number_format($amount, 2) . " payout ({$withdrawal->withdrawal_reference})",
                $withdrawal,
                $lockedOwner->id
            );

            return $withdrawal;
        });
    }

    /**
     * Admin marks an Owner withdrawal as transferred with bank UTR reference.
     *
     * @throws ValidationException
     */
    public function markWithdrawalPaid(OwnerWithdrawal $withdrawal, User $admin, string $utrNumber, ?string $notes = null): OwnerWithdrawal
    {
        return DB::transaction(function () use ($withdrawal, $admin, $utrNumber, $notes): OwnerWithdrawal {
            $locked = OwnerWithdrawal::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['utr_number' => "Withdrawal {$locked->withdrawal_reference} is already {$locked->status}."]);
            }

            $locked->update([
                'status' => 'paid',
                'utr_number' => trim($utrNumber),
                'admin_notes' => $notes,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);

            activity_log(
                'wallet.withdrawal_paid',
                "Paid ₹" . number_format((float) $locked->amount, 2) . " to {$locked->owner?->business_name} (UTR: {$locked->utr_number})",
                $locked,
                $locked->owner_id
            );

            return $locked->fresh();
        });
    }

    /**
     * Admin rejects a withdrawal request and returns the funds cleanly to Owner's Available Balance.
     *
     * @throws ValidationException
     */
    public function rejectWithdrawal(OwnerWithdrawal $withdrawal, User $admin, string $reason): OwnerWithdrawal
    {
        return DB::transaction(function () use ($withdrawal, $admin, $reason): OwnerWithdrawal {
            $locked = OwnerWithdrawal::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['reason' => "Withdrawal {$locked->withdrawal_reference} is already {$locked->status}."]);
            }

            $locked->update([
                'status' => 'rejected',
                'admin_notes' => $reason,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);

            OwnerWalletTransaction::create([
                'reference' => $this->nextRef('WRET'),
                'owner_id' => $locked->owner_id,
                'withdrawal_id' => $locked->id,
                'type' => 'refund_withdrawal',
                'pending_delta' => 0,
                'available_delta' => (float) $locked->amount,
                'gross_amount' => (float) $locked->amount,
                'description' => "Withdrawal rejected & returned ({$locked->withdrawal_reference}): {$reason}",
            ]);

            activity_log(
                'wallet.withdrawal_rejected',
                "Rejected payout {$locked->withdrawal_reference}: {$reason}",
                $locked,
                $locked->owner_id
            );

            return $locked->fresh();
        });
    }

    protected function syncBookingTotalsFromPayments(Booking $booking): void
    {
        $paidPayments = BookingPayment::where('booking_id', $booking->id)
            ->where('status', 'paid')
            ->get();

        $totalFee = round((float) $paidPayments->sum('convenience_fee'), 2);
        $totalCommission = round((float) $paidPayments->sum('platform_commission'), 2);
        $totalOwnerEarning = round((float) $paidPayments->sum('owner_earning'), 2);
        $commissionPct = $this->platformCommissionPercent();

        $booking->update([
            'convenience_fee' => $totalFee,
            'commission_percent' => $commissionPct,
            'platform_commission' => $totalCommission,
            'owner_earning' => $totalOwnerEarning,
        ]);
    }

    protected function nextRef(string $prefix): string
    {
        return $prefix . '-' . now()->format('Ymd') . '-' . Str::upper(Str::random(8));
    }
}
