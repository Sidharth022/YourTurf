<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnerWalletTransaction extends Model
{
    protected $fillable = [
        'reference',
        'owner_id',
        'booking_id',
        'booking_payment_id',
        'booking_refund_id',
        'withdrawal_id',
        'type',
        'pending_delta',
        'available_delta',
        'gross_amount',
        'commission_amount',
        'convenience_fee_amount',
        'available_at',
        'released_at',
        'description',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'pending_delta' => 'decimal:2',
            'available_delta' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'convenience_fee_amount' => 'decimal:2',
            'available_at' => 'datetime',
            'released_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function bookingPayment(): BelongsTo
    {
        return $this->belongsTo(BookingPayment::class);
    }

    public function bookingRefund(): BelongsTo
    {
        return $this->belongsTo(BookingRefund::class);
    }

    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(OwnerWithdrawal::class, 'withdrawal_id');
    }
}
