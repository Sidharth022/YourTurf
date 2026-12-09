<?php

namespace App\Services;

use App\Mail\RegistrationOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public const EXPIRY_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Generate a 6-digit OTP, persist its hash, and email it via configured SMTP.
     *
     * @return array{otp_record: EmailOtp, mail_sent: bool, error: ?string}
     */
    public function sendRegistrationOtp(User $user): array
    {
        $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = DB::transaction(function () use ($user, $plainOtp): EmailOtp {
            // Invalidate any earlier unverified OTPs for this user
            EmailOtp::where('user_id', $user->id)
                ->where('purpose', 'registration')
                ->whereNull('verified_at')
                ->delete();

            return EmailOtp::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'otp_hash' => Hash::make($plainOtp),
                'purpose' => 'registration',
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
                'last_sent_at' => now(),
            ]);
        });

        try {
            Mail::to($user->email)->send(new RegistrationOtpMail($user, $plainOtp, self::EXPIRY_MINUTES));

            return ['otp_record' => $record, 'mail_sent' => true, 'error' => null];
        } catch (\Throwable $e) {
            Log::warning('Registration OTP email delivery failed', [
                'user_id' => $user->id,
                'email' => $user->email,
                'message' => $e->getMessage(),
            ]);

            return ['otp_record' => $record, 'mail_sent' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Remaining seconds before user can request another OTP resend.
     */
    public function resendCooldownSeconds(User $user): int
    {
        $latest = EmailOtp::where('user_id', $user->id)
            ->where('purpose', 'registration')
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (! $latest || ! $latest->last_sent_at) {
            return 0;
        }

        $elapsed = (int) $latest->last_sent_at->diffInSeconds(now());

        return max(0, self::RESEND_COOLDOWN_SECONDS - $elapsed);
    }

    /**
     * Verify a 6-digit OTP and mark the user's email as verified on success.
     *
     * @return array{ok: bool, message: string}
     */
    public function verifyRegistrationOtp(User $user, string $inputOtp): array
    {
        return DB::transaction(function () use ($user, $inputOtp): array {
            $record = EmailOtp::where('user_id', $user->id)
                ->where('purpose', 'registration')
                ->whereNull('verified_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $record) {
                return ['ok' => false, 'message' => 'No active verification code found. Please click Resend OTP.'];
            }

            if ($record->isExpired()) {
                return ['ok' => false, 'message' => 'Your verification code has expired. Please request a new OTP.'];
            }

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                return ['ok' => false, 'message' => 'Maximum OTP attempts exceeded. Please request a new OTP.'];
            }

            if (! Hash::check(trim($inputOtp), $record->otp_hash)) {
                $record->increment('attempts');
                $remaining = max(0, self::MAX_ATTEMPTS - $record->attempts);

                return [
                    'ok' => false,
                    'message' => $remaining > 0
                        ? "Incorrect OTP code. {$remaining} attempt(s) remaining."
                        : 'Maximum OTP attempts exceeded. Please request a new OTP.',
                ];
            }

            $record->update(['verified_at' => now()]);
            $user->forceFill(['email_verified_at' => now()])->save();

            return ['ok' => true, 'message' => 'Email verified successfully!'];
        });
    }
}
