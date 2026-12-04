<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\Plan;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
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

    public function register(Request $request, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'account_type' => ['required', 'in:customer,owner'],
            'business_name' => ['required_if:account_type,owner', 'nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'billing_cycle' => ['nullable', 'in:monthly,yearly'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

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

                $plan = ! empty($validated['plan_id'])
                    ? Plan::find($validated['plan_id'])
                    : Plan::where('is_active', true)->orderBy('sort_order')->first();

                if ($plan) {
                    $billingCycle = $validated['billing_cycle'] ?? 'monthly';
                    $checkoutPayment = $paymentService->initiateOwnerRegistrationCheckout($owner, $plan, $billingCycle);
                } else {
                    $owner->update(['status' => 'active']);
                }
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        activity_log('user.register', 'New ' . $user->role . ' account registered', $user);

        if ($user->isOwner() && $checkoutPayment) {
            return redirect()->route('owner.registration.checkout')
                ->with('success', 'Registered successfully! Complete ₹' . number_format((float) $checkoutPayment->total_amount, 0) . ' payment to unlock your Owner portal.');
        }

        return redirect()->intended(route($user->dashboardRoute()))
            ->with('success', "Registered successfully! Welcome to YourTurf, {$user->name}.");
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
