<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\User;
use App\Services\OtpService;
use App\Services\OwnerVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request, OtpService $otpService): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Your account is deactivated.'])
                ->onlyInput('email');
        }

        // Enforce email OTP verification before granting authenticated portal access
        if ($user->email_verified_at === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $request->session()->put('pending_otp_user_id', $user->id);

            if ($otpService->resendCooldownSeconds($user) === 0) {
                $otpService->sendRegistrationOtp($user);
            }

            return redirect()->route('otp.verify.show')
                ->with('info', "Please verify your email with the 6-digit OTP sent to {$user->email} before signing in.");
        }

        activity_log('user.login', 'User logged into the platform', $user);

        if ($user->isOwner() && $user->owner) {
            $signupFee = max(0.0, (float) setting('owner_signup_verification_fee', 49));
            if ($signupFee > 0 && ($user->owner->status === 'pending' || ! $user->owner->verification_fee_paid)) {
                return redirect()->route('owner.registration.checkout')
                    ->with('info', 'Please complete your ₹' . number_format($signupFee, 0) . ' one-time Owner signup verification payment to activate your account.');
            }

            if ($user->owner->status === 'pending') {
                $user->owner->update(['status' => 'active', 'verification_fee_paid' => true]);
            }
        }

        return redirect()->intended(route($user->dashboardRoute()))
            ->with('success', "Welcome back, {$user->name}! Logged in successfully.");
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(
        Request $request,
        OtpService $otpService,
        OwnerVerificationService $verificationService
    ): RedirectResponse
    {
        $inputEmail = trim((string) $request->input('email', ''));
        $reusableUnverifiedUser = $inputEmail !== ''
            ? User::where('email', $inputEmail)->whereNull('email_verified_at')->first()
            : null;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($reusableUnverifiedUser?->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'account_type' => ['required', 'in:customer,owner'],
            'business_name' => ['required_if:account_type,owner', 'nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validated['account_type'] === 'owner' && ! empty($validated['phone'])) {
            $verificationService->assertPhoneAvailableForFreeOwner(
                $validated['phone'],
                $reusableUnverifiedUser?->owner?->id
            );
        }

        $user = DB::transaction(function () use ($validated, $reusableUnverifiedUser): User {
            if ($reusableUnverifiedUser) {
                $user = $reusableUnverifiedUser;
                $user->update([
                    'name' => $validated['name'],
                    'phone' => $validated['phone'] ?? null,
                    'role' => $validated['account_type'],
                    'is_active' => true,
                    'password' => Hash::make($validated['password']),
                ]);
            } else {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'role' => $validated['account_type'],
                    'is_active' => true,
                    'email_verified_at' => null,
                    'password' => Hash::make($validated['password']),
                ]);
            }

            if ($user->isOwner()) {
                $owner = $user->owner;
                if (! $owner) {
                    $baseSlug = Str::slug($validated['business_name']);
                    $slug = $baseSlug ?: 'turf-owner';
                    $counter = 1;
                    while (Owner::withTrashed()->where('slug', $slug)->exists()) {
                        $slug = ($baseSlug ?: 'turf-owner') . '-' . $counter++;
                    }

                    // Owners verify email OTP and complete the one-time ₹49 signup verification (0 = free).
                    $signupFee = max(0.0, (float) setting('owner_signup_verification_fee', 49));
                    $owner = Owner::create([
                        'user_id' => $user->id,
                        'business_name' => $validated['business_name'],
                        'slug' => $slug,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'state' => $validated['state'] ?? null,
                        'city' => $validated['city'] ?? null,
                        'status' => $signupFee > 0 ? 'pending' : 'active',
                        'verification_fee_paid' => $signupFee <= 0,
                    ]);
                } else {
                    $signupFee = max(0.0, (float) setting('owner_signup_verification_fee', 49));
                    $owner->update([
                        'business_name' => $validated['business_name'],
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'state' => $validated['state'] ?? $owner->state,
                        'city' => $validated['city'] ?? $owner->city,
                        'status' => $signupFee > 0 && ! $owner->verification_fee_paid ? 'pending' : 'active',
                    ]);
                }
            }

            return $user;
        });

        $otpResult = $otpService->sendRegistrationOtp($user);
        $request->session()->put('pending_otp_user_id', $user->id);

        activity_log('user.register_pending_otp', 'Registered ' . $user->role . ' account (awaiting OTP verification)', $user);

        if (! $otpResult['mail_sent']) {
            return redirect()->route('otp.verify.show')
                ->with('warning', "Account created, but we couldn't deliver the OTP email right now. Click Resend OTP to try again.");
        }

        return redirect()->route('otp.verify.show')
            ->with('success', "Almost there! Enter the 6-digit verification OTP sent to {$user->email}.");
    }

    public function logout(Request $request): RedirectResponse
    {
        activity_log('user.logout', 'User logged out');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Logged out successfully.');
    }
}
