<?php

use App\Models\ActivityLog;
use App\Models\Owner;
use App\Models\Setting;
use App\Models\Turf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

if (! function_exists('setting')) {
    /**
     * Retrieve a platform setting from cache/database safely.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        try {
            return Setting::getValue($key, $default);
        } catch (Throwable) {
            return $default;
        }
    }
}

if (! function_exists('feature_enabled')) {
    /**
     * Whether an optional owner-panel module (see config/features.php) is switched on.
     */
    function feature_enabled(string $feature): bool
    {
        return (bool) config('features.' . $feature, false);
    }
}

if (! function_exists('current_owner')) {
    /**
     * Get the currently authenticated Owner tenant profile, if any.
     */
    function current_owner(): ?Owner
    {
        $user = Auth::user();

        if (! $user || ! $user->isOwner()) {
            return null;
        }

        return $user->owner;
    }
}

if (! function_exists('dashboard_url')) {
    /**
     * Get the dashboard URL matching the authenticated user's role.
     */
    function dashboard_url(): string
    {
        $user = Auth::user();

        if (! $user) {
            return route('login');
        }

        return route($user->dashboardRoute());
    }
}

if (! function_exists('format_currency')) {
    /**
     * Format an amount in INR by default.
     */
    function format_currency(float|int|string $amount, string $symbol = '₹'): string
    {
        return $symbol . number_format((float) $amount, 2);
    }
}

if (! function_exists('activity_log')) {
    /**
     * Persist a concise audit entry in activity_logs.
     */
    function activity_log(
        string $action,
        ?string $description = null,
        ?Model $model = null,
        ?int $ownerId = null
    ): void {
        try {
            $user = Auth::user();
            $resolvedOwnerId = $ownerId ?? ($user?->isOwner() ? $user->owner?->id : null);

            ActivityLog::create([
                'user_id' => $user?->id,
                'owner_id' => $resolvedOwnerId,
                'action' => $action,
                'model_type' => $model ? get_class($model) : null,
                'model_id' => $model?->getKey(),
                'description' => $description,
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable) {
            // Do not interrupt application flow if audit logging fails during bootstrap.
        }
    }
}

if (! function_exists('turf_photo_url')) {
    /**
     * Resolve a crisp cricket or football turf photograph for the venue.
     */
    function turf_photo_url(?Turf $turf = null): string
    {
        if ($turf && $turf->featured_image) {
            return asset('storage/' . $turf->featured_image);
        }

        $sports = array_map('strtolower', $turf?->sports ?? []);
        if (in_array('box cricket', $sports, true) && ! ($turf?->open_247 ?? false)) {
            return asset('images/turf-cricket-arena.jpg');
        }

        if ($turf && ($turf->open_247 || ((int) $turf->id % 2 === 0))) {
            return asset('images/turf-hero-pitch.jpg');
        }

        return asset('images/turf-football-club.jpg');
    }
}
