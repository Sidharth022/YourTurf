<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\Plan;
use App\Models\User;
use App\Services\OtpService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OtpVerificationController extends Controller
{
    public function show(Request $request, OtpService $otpService): View|RedirectResponse
    {
        $user = $this->resolvePendingUser($request);
        if (! $user) {
            return redirect()->route('register')
                ->with('info', 'Please register or sign in to verify your email address.');
        }

        if ($user->email_verified_at !== null) {
            $request->session()->forget('pending_otp_user_id');

            return redirect()->route('login')
                ->with('success', 'Your email is already verified. Please sign in.');
        }

        $latestOtp = EmailOtp::where('user_id', $user->id)
            ->where('purpose', 'registration')
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        $cooldown = $otpService->resendCooldownSeconds($user);

        return view('auth.verify-otp', compact('user', 'latestOtp', 'cooldown'));
    }

    public function verify(Request $request, OtpService $otpService, PaymentService $paymentService): RedirectResponse
    {
        $user = $this->resolvePendingUser($request);
        if (! $user) {
            return redirect()->route('register')
                ->with('error', 'Verification session expired. Please register or sign in again.');
        }

        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Please enter the 6-digit verification code.',
            'otp.digits' => 'The verification code must be exactly 6 digits.',
        ]);

        $result = $otpService->verifyRegistrationOtp($user, $validated['otp']);

        if (! $result['ok']) {
            return back()->withErrors(['otp' => $result['message']])->withInput();
        }

        $user->refresh();
        $request->session()->forget('pending_otp_user_id');

        Auth::login($user);
        $request->session()->regenerate();

        activity_log('user.otp_verified', "Verified email OTP for {$user->email}", $user);

        if ($user->isOwner() && $user->owner?->status === 'pending') {
            $owner = $user->owner;
            $hasPendingPayment = $owner->subscriptionPayments()->where('status', 'pending')->exists();

            if (! $hasPendingPayment) {
                $plan = $owner->pending_plan_id
                    ? Plan::where('is_active', true)->find($owner->pending_plan_id)
                    : Plan::where('is_active', true)->orderBy('sort_order')->first();

                if ($plan) {
                    $paymentService->initiateOwnerRegistrationCheckout(
                        $owner,
                        $plan,
                        $owner->pending_billing_cycle ?: 'monthly',
                        (bool) $owner->pending_auto_renew
                    );
                }
            }

            return redirect()->route('owner.registration.checkout')
                ->with('success', 'Email verified! Complete your Owner plan payment to activate your portal.');
        }

        return redirect()->intended(route($user->dashboardRoute()))
            ->with('success', "Email verified! Welcome to YourTurf, {$user->name}.");
    }

    public function resend(Request $request, OtpService $otpService): RedirectResponse
    {
        $user = $this->resolvePendingUser($request);
        if (! $user) {
            return redirect()->route('register')
                ->with('error', 'Verification session expired. Please register again.');
        }

        $cooldown = $otpService->resendCooldownSeconds($user);
        if ($cooldown > 0) {
            return back()->with('warning', "Please wait {$cooldown} seconds before requesting another OTP.");
        }

        $result = $otpService->sendRegistrationOtp($user);

        if (! $result['mail_sent']) {
            return back()->with('error', 'Could not send OTP email via SMTP right now. Please verify your email address or try again.');
        }

        activity_log('user.otp_resent', "Resent registration OTP to {$user->email}", $user);

        return back()->with('success', "A fresh 6-digit verification OTP has been sent to {$user->email}.");
    }

    protected function resolvePendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('pending_otp_user_id');

        return $userId ? User::find($userId) : null;
    }
}
