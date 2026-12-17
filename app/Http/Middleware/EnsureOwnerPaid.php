<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerPaid
{
    /**
     * Ensure Turf Owners have completed registration AND hold an active (non-expired) subscription plan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->isOwner()) {
            $owner = $user->owner;

            if ($owner && $owner->status === 'pending') {
                return redirect()->route('owner.registration.checkout')
                    ->with('info', 'Please complete your Turf Owner registration payment (starts at ₹499/mo) to activate your portal.');
            }

            if ($owner && $owner->status === 'suspended') {
                abort(403, 'Your owner account is currently suspended. Please contact SaimanTech support.');
            }

            if (
                $owner
                && ! $request->routeIs('owner.subscription.*', 'owner.registration.*')
                && $owner->activeSubscription() === null
            ) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Your subscription plan has expired or is inactive. Please renew a plan first.',
                    ], 402);
                }

                return redirect()->route('owner.subscription.index')
                    ->with('error', 'Your subscription plan has expired or is inactive. Renew or choose a plan to restore portal and booking access.');
            }
        }

        return $next($request);
    }
}
