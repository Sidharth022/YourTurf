<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
    ];

    /**
     * Retrieve a cached setting value by key.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = Cache::remember('platform_settings_map', 3600, function () {
            return static::query()->pluck('value', 'key')->toArray();
        });

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * Set or update a setting value and flush the settings cache.
     */
    public static function setValue(string $key, mixed $value, string $group = 'general', string $type = 'string'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? ''), 'group' => $group, 'type' => $type]
        );

        Cache::forget('platform_settings_map');
    }
}
