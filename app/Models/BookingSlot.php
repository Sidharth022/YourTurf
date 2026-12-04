<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingSlot extends Model
{
    protected $fillable = [
        'booking_id',
        'turf_id',
        'ground_id',
        'slot_date',
        'start_time',
        'end_time',
        'slot_start_at',
        'slot_end_at',
        'rate',
        'pricing_rule_label',
        'status',
        'lock_key',
    ];

    protected function casts(): array
    {
        return [
            'slot_date' => 'date',
            'slot_start_at' => 'datetime',
            'slot_end_at' => 'datetime',
            'rate' => 'decimal:2',
        ];
    }

    public static function makeLockKey(int $turfId, ?int $groundId, \DateTimeInterface $slotStartAt): string
    {
        return sprintf('slot:%d:%d:%s', $turfId, $groundId ?? 0, $slotStartAt->format('YmdHi'));
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function turf(): BelongsTo
    {
        return $this->belongsTo(Turf::class);
    }

    public function ground(): BelongsTo
    {
        return $this->belongsTo(Ground::class);
    }
}
