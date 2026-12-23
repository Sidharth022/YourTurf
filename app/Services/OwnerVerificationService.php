<?php

namespace App\Services;

use App\Models\Owner;
use App\Models\Turf;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OwnerVerificationService
{
    public function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }

        return $digits;
    }

    /**
     * Prevent one person from claiming multiple Free Starter accounts using the same mobile number.
     *
     * @throws ValidationException
     */
    public function assertPhoneAvailableForFreeOwner(?string $phone, ?int $ignoreOwnerId = null): void
    {
        $normalized = $this->normalizePhone($phone);
        if ($normalized === '' || strlen($normalized) < 10) {
            return;
        }

        $duplicateExists = Owner::query()
            ->when($ignoreOwnerId, fn ($q) => $q->where('id', '!=', $ignoreOwnerId))
            ->where(function ($q) use ($normalized) {
                $q->where('phone', $normalized)
                    ->orWhere('phone', '+91' . $normalized)
                    ->orWhere('phone', '91' . $normalized);
            })
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'phone' => 'This mobile number is already associated with another turf owner account. Add multiple turfs from your single owner workspace.',
            ]);
        }
    }

    /**
     * Issue a 6-digit phone verification OTP for owner KYC & anti-spam protection.
     */
    public function sendPhoneOtp(Owner $owner, string $rawPhone): array
    {
        $normalized = $this->normalizePhone($rawPhone);
        if (strlen($normalized) < 10) {
            throw ValidationException::withMessages(['phone' => 'Please enter a valid 10-digit Indian mobile number.']);
        }

        $this->assertPhoneAvailableForFreeOwner($normalized, $owner->id);

        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $owner->update([
            'phone' => $normalized,
            'phone_otp_code' => Hash::make($otp),
            'phone_otp_expires_at' => now()->addMinutes(10),
        ]);
        $owner->user?->update(['phone' => $normalized]);

        activity_log('owner.phone_otp_sent', "Issued mobile verification OTP for {$normalized}", $owner, $owner->id);

        Log::info('Owner Mobile Verification OTP issued', [
            'owner_id' => $owner->id,
            'phone' => $normalized,
            'otp_preview' => app()->environment('production') ? '***' : $otp,
        ]);

        return ['phone' => $normalized, 'otp' => app()->environment('production') ? null : $otp];
    }

    /**
     * Verify owner's 6-digit mobile OTP.
     */
    public function verifyPhoneOtp(Owner $owner, string $otp): bool
    {
        if (empty($owner->phone_otp_code) || ! $owner->phone_otp_expires_at || $owner->phone_otp_expires_at->isPast()) {
            return false;
        }

        if (! Hash::check(trim($otp), (string) $owner->phone_otp_code)) {
            return false;
        }

        $owner->update([
            'phone_verified_at' => now(),
            'phone_otp_code' => null,
            'phone_otp_expires_at' => null,
        ]);

        activity_log('owner.phone_verified', "Verified mobile number {$owner->phone}", $owner, $owner->id);

        return true;
    }

    /**
     * Decide automatically whether a submitted turf publishes immediately or gets flagged for Admin review.
     *
     * @return array{status: string, auto_approved: bool, reason: ?string}
     */
    public function evaluateTurfSubmission(
        Owner $owner,
        ?Turf $existingTurf,
        ?string $city,
        ?string $address,
        ?string $mapLink
    ): array {
        if ($existingTurf && $existingTurf->status === 'approved') {
            return ['status' => 'approved', 'auto_approved' => (bool) $existingTurf->auto_approved, 'reason' => null];
        }

        $fingerprint = Turf::makeLocationFingerprint($city, $address);
        $cleanMap = trim((string) $mapLink);

        $duplicateVenue = Turf::query()
            ->where('owner_id', '!=', $owner->id)
            ->when($existingTurf, fn ($q) => $q->where('id', '!=', $existingTurf->id))
            ->whereNotIn('status', ['rejected'])
            ->where(function ($q) use ($fingerprint, $cleanMap) {
                if ($fingerprint) {
                    $q->where('location_fingerprint', $fingerprint);
                }
                if ($cleanMap !== '') {
                    $fingerprint ? $q->orWhere('map_link', $cleanMap) : $q->where('map_link', $cleanMap);
                }
                if (! $fingerprint && $cleanMap === '') {
                    $q->whereRaw('1 = 0');
                }
            })
            ->exists();

        if ($duplicateVenue) {
            return [
                'status' => 'pending',
                'auto_approved' => false,
                'reason' => 'Duplicate venue address or map link detected under another owner account. Held for Admin verification.',
            ];
        }

        $requiresVerificationFee = (float) setting('owner_signup_verification_fee', 49) > 0;
        $hasPaidGate = ! $requiresVerificationFee || $owner->verification_fee_paid;
        $emailVerified = $owner->user?->email_verified_at !== null;
        $phoneVerified = $owner->phone_verified_at !== null;
        $notFlagged = $owner->kyc_status !== 'flagged';

        if ($owner->status === 'active' && $hasPaidGate && $emailVerified && $phoneVerified && $notFlagged) {
            return ['status' => 'approved', 'auto_approved' => true, 'reason' => null];
        }

        return [
            'status' => 'pending',
            'auto_approved' => false,
            'reason' => null,
        ];
    }
}
