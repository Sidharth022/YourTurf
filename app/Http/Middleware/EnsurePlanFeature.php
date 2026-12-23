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

        if (in_array($feature, ['whatsapp_enabled', 'custom_forms_enabled'], true)) {
            abort(404);
        }

        if (! $owner || ! plan_allows($feature, $owner)) {
            $label = str_replace(['_', '-'], ' ', $moduleName);

            abort(403, "Access restricted: {$label} is not available for your account.");
        }

        return $next($request);
    }
}
