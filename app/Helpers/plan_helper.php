<?php

use App\Models\Owner;
use App\Models\Plan;

if (! function_exists('owner_active_plan')) {
    /**
     * Resolve the active Plan for the given Owner (or current logged-in Owner).
     */
    function owner_active_plan(?Owner $owner = null): ?Plan
    {
        $owner = $owner ?? current_owner();
        if (! $owner) {
            return null;
        }

        return $owner->activeSubscription()?->plan;
    }
}

if (! function_exists('plan_allows')) {
    /**
     * Check whether the Owner's active subscription enables a feature flag.
     * Examples: 'services_enabled', 'analytics_enabled', 'leads_enabled', 'custom_forms_enabled', 'coupons_enabled', 'whatsapp_enabled'.
     */
    function plan_allows(string $feature, ?Owner $owner = null): bool
    {
        $plan = owner_active_plan($owner);
        if (! $plan) {
            return false;
        }

        return (bool) data_get($plan, $feature, false);
    }
}

if (! function_exists('plan_remaining_limit')) {
    /**
     * Return remaining quota for a resource ('turfs', 'grounds', 'staff', 'services').
     * Returns -1 when the plan allows unlimited usage.
     */
    function plan_remaining_limit(string $resource, int $currentUsage = 0, ?Owner $owner = null): int
    {
        $plan = owner_active_plan($owner);
        if (! $plan) {
            return 0;
        }

        $column = 'max_' . $resource;
        $limit = (int) ($plan->{$column} ?? 0);

        if ($limit < 0) {
            return -1;
        }

        return max(0, $limit - $currentUsage);
    }
}

if (! function_exists('plan_limit_reached')) {
    /**
     * Determine whether an Owner has reached their plan cap for a given resource.
     */
    function plan_limit_reached(string $resource, int $currentUsage = 0, ?Owner $owner = null): bool
    {
        $remaining = plan_remaining_limit($resource, $currentUsage, $owner);

        return $remaining === 0;
    }
}
