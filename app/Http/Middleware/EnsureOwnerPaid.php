<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerPaid
{
    /**
     * Ensure newly self-registered Turf Owners complete their paid registration fee (₹200+) before entering the dashboard.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->isOwner()) {
            $owner = $user->owner;

            if ($owner && $owner->status === 'pending') {
                return redirect()->route('owner.registration.checkout')
                    ->with('info', 'Please complete your Turf Owner registration payment (starts at ₹200) to activate your portal.');
            }

            if ($owner && $owner->status === 'suspended') {
                abort(403, 'Your owner account is currently suspended. Please contact SaimanTech support.');
            }
        }

        return $next($request);
    }
}
