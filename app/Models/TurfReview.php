<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TurfReview extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'turf_id',
        'owner_id',
        'booking_id',
        'is_verified_booking',
        'rating',
        'title',
        'comment',
        'match_date',
        'status',
        'owner_reply',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_verified_booking' => 'boolean',
            'match_date' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function turf(): BelongsTo
    {
        return $this->belongsTo(Turf::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }
}
