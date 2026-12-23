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
     * Check whether the platform unlocks a feature for an active Owner.
     * WhatsApp integration and Custom Form Builder are disabled platform-wide in favor of default forms & Email alerts.
     */
    function plan_allows(string $feature, ?Owner $owner = null): bool
    {
        $owner = $owner ?? current_owner();
        if (! $owner || $owner->status !== 'active') {
            return false;
        }

        if (in_array($feature, ['whatsapp_enabled', 'custom_forms_enabled'], true)) {
            return false;
        }

        return in_array($feature, [
            'services_enabled',
            'analytics_enabled',
            'leads_enabled',
            'coupons_enabled',
            'advanced_reports_enabled',
        ], true);
    }
}

if (! function_exists('plan_remaining_limit')) {
    /**
     * Return remaining quota for a resource ('turfs', 'grounds', 'staff', 'services').
     * Single-commission mode grants unlimited usage (-1) to all active owners.
     */
    function plan_remaining_limit(string $resource, int $currentUsage = 0, ?Owner $owner = null): int
    {
        $owner = $owner ?? current_owner();
        if (! $owner || $owner->status !== 'active') {
            return 0;
        }

        return -1;
    }
}

if (! function_exists('plan_limit_reached')) {
    /**
     * Determine whether an Owner has reached a resource cap (unlimited in commission-only mode).
     */
    function plan_limit_reached(string $resource, int $currentUsage = 0, ?Owner $owner = null): bool
    {
        return false;
    }
}
