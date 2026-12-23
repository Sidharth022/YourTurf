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

    protected $attributes = [
        'on_arrival_min_percent' => 10,
    ];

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
        'location_fingerprint',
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
        'on_arrival_min_percent',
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
        'auto_approved',
        'rejection_reason',
        'featured_image',
        'banner_title',
        'banner_subtitle',
        'banner_image',
        'logo',
        'primary_color',
        'secondary_color',
        'gallery_images',
        'contact_email',
        'contact_phone',
        'map_embed_url',
        'social_links',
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
            'advance_percent' => 'integer',
            'on_arrival_min_percent' => 'integer',
            'auto_confirm' => 'boolean',
            'online_payment_enabled' => 'boolean',
            'offline_payment_enabled' => 'boolean',
            'is_draft' => 'boolean',
            'auto_approved' => 'boolean',
            'gallery_images' => 'array',
            'social_links' => 'array',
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

    /**
     * Weekly hours in Monday→Sunday order with times normalised to HH:MM.
     *
     * MySQL JSON columns re-order object keys (by length, then alphabetically),
     * so iterating the raw cast array shows days out of order. Older saves may
     * also hold loose values such as "20" instead of "20:00".
     */
    public function orderedWeeklyHours(): array
    {
        $stored = is_array($this->weekly_hours) ? $this->weekly_hours : [];
        $ordered = [];

        foreach (self::defaultWeeklyHours() as $day => $default) {
            $row = is_array($stored[$day] ?? null) ? $stored[$day] : $default;
            $ordered[$day] = [
                'open' => self::normalizeClockTime($row['open'] ?? null, $default['open']),
                'close' => self::normalizeClockTime($row['close'] ?? null, $default['close']),
                'is_closed' => ! empty($row['is_closed']),
            ];
        }

        return $ordered;
    }

    /**
     * Normalise "6", "6:5"-style input to "06:00"/"HH:MM"; allows "24:00" as end of day.
     * Returns $fallback when the value is not a valid clock time.
     */
    public static function normalizeClockTime(mixed $value, string $fallback): string
    {
        $value = trim((string) $value);

        if (preg_match('/^(\d{1,2})(?:[:.](\d{2}))?$/', $value, $m)) {
            $hour = (int) $m[1];
            $minute = (int) ($m[2] ?? 0);

            if (($hour < 24 && $minute < 60) || ($hour === 24 && $minute === 0)) {
                return sprintf('%02d:%02d', $hour, $minute);
            }
        }

        return $fallback;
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

    public function onArrivalMinPercent(): int
    {
        $turfPct = max(0, min(100, (int) ($this->on_arrival_min_percent ?? 0)));
        $platformFloor = (int) setting('min_on_arrival_percent', 0);

        return max($turfPct, max(0, min(100, $platformFloor)));
    }

    public static function makeLocationFingerprint(?string $city, ?string $address): ?string
    {
        $cleanCity = strtolower(preg_replace('/[^a-z0-9]/', '', (string) $city));
        $cleanAddress = strtolower(preg_replace('/[^a-z0-9]/', '', (string) $address));

        if ($cleanCity === '' || strlen($cleanAddress) < 6) {
            return null;
        }

        return substr($cleanCity . '|' . $cleanAddress, 0, 250);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(TurfInquiry::class)->latest();
    }

    public function resolveMediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'images/') || str_starts_with($path, 'assets/')) {
            return asset($path);
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    public function bannerImageUrl(): string
    {
        return $this->resolveMediaUrl($this->banner_image) ?: turf_photo_url($this);
    }

    public function logoUrl(): ?string
    {
        return $this->resolveMediaUrl($this->logo)
            ?: $this->resolveMediaUrl($this->owner?->logo);
    }

    /**
     * Resolve gallery image URLs for LightGallery, falling back cleanly when none are uploaded.
     *
     * @return array<int, string>
     */
    public function galleryPhotoUrls(): array
    {
        $paths = array_values(array_filter($this->gallery_images ?? [], fn ($item) => is_string($item) && trim($item) !== ''));

        if ($paths !== []) {
            return array_values(array_unique(array_filter(array_map(fn (string $path) => $this->resolveMediaUrl($path), $paths))));
        }

        return array_values(array_unique([
            $this->bannerImageUrl(),
            asset('images/turf-cricket-arena.jpg'),
            asset('images/turf-football-club.jpg'),
            asset('images/turf-hero-pitch.jpg'),
        ]));
    }

    public function themePrimaryColor(): string
    {
        $color = (string) ($this->primary_color ?: '#0F7B56');

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? strtoupper($color) : '#0F7B56';
    }

    public function themeSecondaryColor(): string
    {
        $color = (string) ($this->secondary_color ?: '#0D1912');

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? strtoupper($color) : '#0D1912';
    }

    public function primaryRgb(): string
    {
        return self::hexToRgbString($this->themePrimaryColor());
    }

    public function secondaryRgb(): string
    {
        return self::hexToRgbString($this->themeSecondaryColor());
    }

    public function primaryContrastColor(): string
    {
        return self::contrastColorForHex($this->themePrimaryColor());
    }

    public function secondaryContrastColor(): string
    {
        return self::contrastColorForHex($this->themeSecondaryColor());
    }

    /**
     * Brand colour safe for text on white: the primary colour darkened just enough
     * to reach WCAG AA (4.5:1). Bright owner colours stay as fills; text stays legible.
     */
    public function primaryTextColor(): string
    {
        return self::readableOnWhite($this->themePrimaryColor());
    }

    public static function contrastColorForHex(string $hex): string
    {
        $luminance = self::relativeLuminance($hex);
        if ($luminance === null) {
            return '#FFFFFF';
        }

        // WCAG 2 contrast: choose whichever text colour contrasts more with the fill.
        // (The old YIQ >= 165 cut-off put white text on mid greens like #74BE81 at ~2.2:1.)
        $darkText = 0.0091; // luminance of #0F172A
        $contrastWithWhite = 1.05 / ($luminance + 0.05);
        $contrastWithDark = ($luminance + 0.05) / ($darkText + 0.05);

        return $contrastWithDark > $contrastWithWhite ? '#0F172A' : '#FFFFFF';
    }

    public static function readableOnWhite(string $hex, float $minContrast = 4.5): string
    {
        $clean = ltrim($hex, '#');
        if (! preg_match('/^[0-9A-Fa-f]{6}$/', $clean)) {
            return '#0F7B56';
        }

        $rgb = [hexdec(substr($clean, 0, 2)), hexdec(substr($clean, 2, 2)), hexdec(substr($clean, 4, 2))];

        for ($factor = 1.0; $factor > 0; $factor -= 0.04) {
            $candidate = sprintf('#%02X%02X%02X', ...array_map(fn ($c) => (int) round($c * $factor), $rgb));
            if (1.05 / (self::relativeLuminance($candidate) + 0.05) >= $minContrast) {
                return $candidate;
            }
        }

        return '#0F172A';
    }

    public static function relativeLuminance(string $hex): ?float
    {
        $clean = ltrim($hex, '#');
        if (! preg_match('/^[0-9A-Fa-f]{6}$/', $clean)) {
            return null;
        }

        $channel = static function (string $pair): float {
            $c = hexdec($pair) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $channel(substr($clean, 0, 2))
            + 0.7152 * $channel(substr($clean, 2, 2))
            + 0.0722 * $channel(substr($clean, 4, 2));
    }

    public static function hexToRgbString(string $hex): string
    {
        $clean = ltrim($hex, '#');
        if (strlen($clean) !== 6) {
            return '15, 123, 86';
        }

        return hexdec(substr($clean, 0, 2)) . ', '
            . hexdec(substr($clean, 2, 2)) . ', '
            . hexdec(substr($clean, 4, 2));
    }

    public function resolvedContactEmail(): ?string
    {
        return $this->contact_email ?: $this->owner?->email;
    }

    public function resolvedContactPhone(): ?string
    {
        return $this->contact_phone ?: $this->owner?->phone;
    }

    public function resolvedMapEmbedUrl(): ?string
    {
        $raw = trim((string) $this->map_embed_url);
        if ($raw !== '' && str_starts_with($raw, 'https://') && (str_contains($raw, 'output=embed') || str_contains($raw, '/maps/embed'))) {
            return $raw;
        }

        $query = trim(implode(', ', array_filter([$this->name, $this->address, $this->city, $this->state, $this->pincode])));
        if ($query === '') {
            return null;
        }

        return 'https://maps.google.com/maps?q=' . rawurlencode($query) . '&t=&z=14&ie=UTF8&iwloc=&output=embed';
    }

    /**
     * @return array<string, string>
     */
    public function resolvedSocialLinks(): array
    {
        $links = is_array($this->social_links) ? $this->social_links : [];

        return array_filter([
            'instagram' => trim((string) ($links['instagram'] ?? '')),
            'facebook' => trim((string) ($links['facebook'] ?? '')),
            'youtube' => trim((string) ($links['youtube'] ?? '')),
            'whatsapp' => trim((string) ($links['whatsapp'] ?? '')),
            'website' => trim((string) ($links['website'] ?? ($this->owner?->website ?? ''))),
        ], fn (string $value) => $value !== '');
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

    public function scopePublishedForPublic($query)
    {
        return $query->where('status', 'approved')
            ->whereHas('owner', fn ($oq) => $oq->where('status', 'active'));
    }

    public function hasActiveOwnerPlan(): bool
    {
        return $this->owner !== null && $this->owner->status === 'active';
    }
}
