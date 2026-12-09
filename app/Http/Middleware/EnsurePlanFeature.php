<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlanFeature
{
    /**
     * Restrict access to plan-gated Owner modules (e.g., services_enabled, analytics_enabled, leads_enabled).
     */
    public function handle(Request $request, Closure $next, string $feature, string $moduleName = 'this module'): Response
    {
        $user = Auth::user();
        $owner = $user?->isOwner() ? $user->owner : null;

        if (! $owner || ! plan_allows($feature, $owner)) {
            $label = str_replace(['_', '-'], ' ', $moduleName);

            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                return redirect()->route('owner.subscription.index')
                    ->with('warning', "Upgrade required: your active plan does not include {$label}.");
            }

            abort(403, "Upgrade required: your active plan does not include {$label}.");
        }

        return $next($request);
    }
}
