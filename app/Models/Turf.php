<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Turf extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'tagline',
        'description',
        'address',
        'city',
        'state',
        'pincode',
        'map_link',
        'ground_type',
        'capacity',
        'sports',
        'amenities',
        'open_247',
        'weekly_hours',
        'closed_dates',
        'base_rate_30min',
        'peak_rate_30min',
        'weekend_rate_30min',
        'peak_start_hour',
        'peak_end_hour',
        'special_discount_percent',
        'special_offer_rule',
        'advance_percent',
        'cancellation_hours',
        'max_advance_days',
        'min_slots',
        'slot_interval_minutes',
        'min_booking_minutes',
        'hold_minutes',
        'auto_confirm',
        'booking_rules_text',
        'cancellation_policy',
        'online_payment_enabled',
        'offline_payment_enabled',
        'sport_rules',
        'wizard_step',
        'is_draft',
        'status',
        'rejection_reason',
        'featured_image',
    ];

    protected function casts(): array
    {
        return [
            'sports' => 'array',
            'sport_rules' => 'array',
            'amenities' => 'array',
            'open_247' => 'boolean',
            'weekly_hours' => 'array',
            'closed_dates' => 'array',
            'base_rate_30min' => 'decimal:2',
            'peak_rate_30min' => 'decimal:2',
            'weekend_rate_30min' => 'decimal:2',
            'auto_confirm' => 'boolean',
            'online_payment_enabled' => 'boolean',
            'offline_payment_enabled' => 'boolean',
            'is_draft' => 'boolean',
        ];
    }

    public static function defaultWeeklyHours(): array
    {
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $hours = [];
        foreach ($days as $day) {
            $hours[$day] = [
                'open' => in_array($day, ['saturday', 'sunday'], true) ? '05:00' : '06:00',
                'close' => '24:00',
                'is_closed' => false,
            ];
        }

        return $hours;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function grounds(): HasMany
    {
        return $this->hasMany(Ground::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function customForms(): HasMany
    {
        return $this->hasMany(CustomForm::class);
    }

    public function favourites(): HasMany
    {
        return $this->hasMany(TurfFavourite::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(TurfReview::class);
    }

    public function publishedReviews(): HasMany
    {
        return $this->hasMany(TurfReview::class)->where('status', 'published')->latest('id');
    }

    public function averageRating(): float
    {
        $avg = $this->publishedReviews()->avg('rating');

        return $avg ? round((float) $avg, 1) : 0.0;
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(TurfCategory::class, 'turf_category_turf')->withTimestamps();
    }

    public function pricingRules(): HasMany
    {
        return $this->hasMany(TurfPricingRule::class)->orderByDesc('priority')->orderBy('id');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(TurfAddon::class)->orderBy('sort_order')->orderBy('id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function slotBlocks(): HasMany
    {
        return $this->hasMany(TurfSlotBlock::class)->orderByDesc('starts_at');
    }

    /**
     * Resolve max player capacity taking sport-specific rules and category cap into account.
     */
    public function maxPlayersForSport(?string $sportName = null, ?TurfCategory $category = null): int
    {
        if ($sportName && isset($this->sport_rules[$sportName])) {
            $rule = $this->sport_rules[$sportName];
            if (is_array($rule) && ! empty($rule['max_players'])) {
                return (int) $rule['max_players'];
            }
            if (is_numeric($rule) && (int) $rule > 0) {
                return (int) $rule;
            }
        }

        if ($category && $category->default_max_players > 0) {
            return (int) $category->default_max_players;
        }

        return max(1, (int) ($this->capacity ?: 22));
    }

    public function slotIntervalMinutes(): int
    {
        return max(30, (int) ($this->slot_interval_minutes ?: 30));
    }

    public function slotDurationLabel(): string
    {
        return self::formatMinutesLabel($this->slotIntervalMinutes());
    }

    public static function formatMinutesLabel(int $minutes): string
    {
        $minutes = max(30, $minutes);
        if ($minutes < 60) {
            return "{$minutes} minutes";
        }

        $hours = $minutes / 60;
        if ($hours === 1 || $hours === 1.0) {
            return '1 hour';
        }

        return fmod((float) $hours, 1.0) === 0.0
            ? (int) $hours . ' hours'
            : rtrim(rtrim(number_format((float) $hours, 1, '.', ''), '0'), '.') . ' hours';
    }
}
