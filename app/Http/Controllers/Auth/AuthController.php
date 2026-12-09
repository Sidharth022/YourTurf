<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\Plan;
use App\Models\User;
<<<<<<< HEAD
=======
use App\Services\OtpService;
>>>>>>> b3fb39d (Changes)
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
<<<<<<< HEAD
=======
use Illuminate\Validation\Rule;
>>>>>>> b3fb39d (Changes)
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

<<<<<<< HEAD
    public function login(Request $request): RedirectResponse
=======
    public function login(Request $request, OtpService $otpService): RedirectResponse
>>>>>>> b3fb39d (Changes)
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

<<<<<<< HEAD
=======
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

>>>>>>> b3fb39d (Changes)
        activity_log('user.login', 'User logged into the platform', $user);

        if ($user->isOwner() && $user->owner?->status === 'pending') {
            return redirect()->route('owner.registration.checkout')
                ->with('info', 'Please complete your Owner registration payment to activate your account.');
        }

        return redirect()->intended(route($user->dashboardRoute()))
            ->with('success', "Welcome back, {$user->name}! Logged in successfully.");
    }

    public function showRegister(): View
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('monthly_price')
            ->get();

        return view('auth.register', compact('plans'));
    }

<<<<<<< HEAD
    public function register(Request $request, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
=======
    public function register(Request $request, PaymentService $paymentService, OtpService $otpService): RedirectResponse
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
>>>>>>> b3fb39d (Changes)
            'phone' => ['nullable', 'string', 'max:20'],
            'account_type' => ['required', 'in:customer,owner'],
            'business_name' => ['required_if:account_type,owner', 'nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'billing_cycle' => ['nullable', 'in:monthly,yearly'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

<<<<<<< HEAD
        $checkoutPayment = null;

        $user = DB::transaction(function () use ($validated, $paymentService, &$checkoutPayment): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => $validated['account_type'],
                'is_active' => true,
                'password' => Hash::make($validated['password']),
            ]);

            if ($user->isOwner()) {
                $baseSlug = Str::slug($validated['business_name']);
                $slug = $baseSlug ?: 'turf-owner';
                $counter = 1;
                while (Owner::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = ($baseSlug ?: 'turf-owner') . '-' . $counter++;
                }

                // Owner registration is PAID (₹200 base or selected plan), so status starts as 'pending' until paid.
                $owner = Owner::create([
                    'user_id' => $user->id,
                    'business_name' => $validated['business_name'],
                    'slug' => $slug,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'city' => $validated['city'] ?? null,
                    'status' => 'pending',
                ]);
=======
        $user = DB::transaction(function () use ($validated, $paymentService, $reusableUnverifiedUser): User {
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

                    // Owner registration is PAID (₹200 base or selected plan), so status starts as 'pending' until paid.
                    $owner = Owner::create([
                        'user_id' => $user->id,
                        'business_name' => $validated['business_name'],
                        'slug' => $slug,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'city' => $validated['city'] ?? null,
                        'status' => 'pending',
                    ]);
                } else {
                    $owner->update([
                        'business_name' => $validated['business_name'],
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'city' => $validated['city'] ?? $owner->city,
                    ]);
                }
>>>>>>> b3fb39d (Changes)

                $plan = ! empty($validated['plan_id'])
                    ? Plan::find($validated['plan_id'])
                    : Plan::where('is_active', true)->orderBy('sort_order')->first();

                if ($plan) {
<<<<<<< HEAD
                    $billingCycle = $validated['billing_cycle'] ?? 'monthly';
                    $checkoutPayment = $paymentService->initiateOwnerRegistrationCheckout($owner, $plan, $billingCycle);
=======
                    $hasPendingForPlan = $owner->subscriptionPayments()
                        ->where('status', 'pending')
                        ->where('plan_id', $plan->id)
                        ->exists();

                    if (! $hasPendingForPlan) {
                        $billingCycle = $validated['billing_cycle'] ?? 'monthly';
                        $paymentService->initiateOwnerRegistrationCheckout($owner, $plan, $billingCycle);
                    }
>>>>>>> b3fb39d (Changes)
                } else {
                    $owner->update(['status' => 'active']);
                }
            }

            return $user;
        });

<<<<<<< HEAD
        Auth::login($user);
        $request->session()->regenerate();

        activity_log('user.register', 'New ' . $user->role . ' account registered', $user);

        if ($user->isOwner() && $checkoutPayment) {
            return redirect()->route('owner.registration.checkout')
                ->with('success', 'Registered successfully! Complete ₹' . number_format((float) $checkoutPayment->total_amount, 0) . ' payment to unlock your Owner portal.');
        }

        return redirect()->intended(route($user->dashboardRoute()))
            ->with('success', "Registered successfully! Welcome to YourTurf, {$user->name}.");
=======
        $otpResult = $otpService->sendRegistrationOtp($user);
        $request->session()->put('pending_otp_user_id', $user->id);

        activity_log('user.register_pending_otp', 'Registered ' . $user->role . ' account (awaiting OTP verification)', $user);

        if (! $otpResult['mail_sent']) {
            return redirect()->route('otp.verify.show')
                ->with('warning', "Account created, but we couldn't deliver the OTP email right now. Click Resend OTP to try again.");
        }

        return redirect()->route('otp.verify.show')
            ->with('success', "Almost there! Enter the 6-digit verification OTP sent to {$user->email}.");
>>>>>>> b3fb39d (Changes)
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
