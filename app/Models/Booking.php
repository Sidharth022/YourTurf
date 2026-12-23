<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'booking_reference',
        'owner_id',
        'turf_id',
        'ground_id',
        'user_id',
        'turf_category_id',
        'sport_name',
        'booking_date',
        'starts_at',
        'ends_at',
        'slot_count',
        'duration_minutes',
        'customer_name',
        'customer_email',
        'customer_phone',
        'player_count',
        'custom_form_answers',
        'notes',
        'slots_subtotal',
        'addons_total',
        'coupon_id',
        'coupon_code',
        'discount_amount',
        'tax_amount',
        'convenience_fee',
        'commission_percent',
        'platform_commission',
        'owner_earning',
        'total_amount',
        'paid_amount',
        'balance_amount',
        'booking_type',
        'payment_option',
        'payment_status',
        'status',
        'hold_expires_at',
        'confirmed_at',
        'reminder_sent_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'hold_expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'custom_form_answers' => 'array',
            'slots_subtotal' => 'decimal:2',
            'addons_total' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'convenience_fee' => 'decimal:2',
            'commission_percent' => 'decimal:2',
            'platform_commission' => 'decimal:2',
            'owner_earning' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function turf(): BelongsTo
    {
        return $this->belongsTo(Turf::class);
    }

    public function ground(): BelongsTo
    {
        return $this->belongsTo(Ground::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TurfCategory::class, 'turf_category_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class)->orderBy('slot_start_at');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(BookingAddon::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class)->latest('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(BookingRefund::class)->latest('id');
    }

    public function isHoldExpired(): bool
    {
        return $this->status === 'held'
            && $this->hold_expires_at !== null
            && $this->hold_expires_at->isPast();
    }

    public function durationLabel(): string
    {
        $hours = intdiv($this->duration_minutes, 60);
        $mins = $this->duration_minutes % 60;

        if ($hours > 0 && $mins > 0) {
            return "{$hours}h {$mins}m";
        }
        if ($hours > 0) {
            return $hours . ' hr' . ($hours > 1 ? 's' : '');
        }

        return "{$mins} mins";
    }

    public function timeWindowLabel(): string
    {
        if (! $this->starts_at || ! $this->ends_at) {
            return '—';
        }

        $crossesMidnight = ! $this->starts_at->isSameDay($this->ends_at) && $this->ends_at->format('H:i') !== '00:00';
        $endText = $this->ends_at->format('H:i') === '00:00' ? '12:00 AM' : $this->ends_at->format('g:i A');

        return $this->starts_at->format('g:i A') . ' – ' . $endText . ($crossesMidnight ? ' (+1d)' : '');
    }
}
