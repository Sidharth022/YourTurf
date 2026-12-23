<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerPaid
{
    /**
     * Ensure Turf Owners are not suspended and have completed one-time signup verification payment when enabled.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->isOwner()) {
            $owner = $user->owner()->first();
            $user->setRelation('owner', $owner);

            if ($owner && $owner->status === 'suspended') {
                abort(403, 'Your owner account is currently suspended. Please contact SaimanTech support.');
            }

            $signupFee = max(0.0, (float) setting('owner_signup_verification_fee', 49));

            if ($owner && ! $request->routeIs('owner.registration.*')) {
                if ($owner->status === 'pending' || ($signupFee > 0 && ! $owner->verification_fee_paid)) {
                    if ($signupFee <= 0 && $user->email_verified_at !== null) {
                        $owner->update([
                            'status' => 'active',
                            'verification_fee_paid' => true,
                        ]);

                        return $next($request);
                    }

                    if (! $request->isMethod('GET') || $request->expectsJson()) {
                        abort(403, 'Please complete your one-time Owner verification payment first.');
                    }

                    return redirect()->route('owner.registration.checkout')
                        ->with('info', 'Please complete your ₹' . number_format($signupFee, 0) . ' one-time Owner signup verification to activate your portal.');
                }
            }
        }

        return $next($request);
    }
}
