<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    /**
     * Hide a switched-off module completely: its pages and form posts return 404.
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(feature_enabled($feature), 404);

        return $next($request);
    }
}
