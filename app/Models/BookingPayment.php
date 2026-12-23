<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPayment extends Model
{
    protected $fillable = [
        'booking_id',
        'owner_id',
        'user_id',
        'payment_reference',
        'gateway_order_id',
        'gateway_payment_id',
        'gateway_signature',
        'amount',
        'convenience_fee',
        'platform_commission',
        'owner_earning',
        'method',
        'gateway_method',
        'payment_kind',
        'status',
        'paid_at',
        'notes',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'convenience_fee' => 'decimal:2',
            'platform_commission' => 'decimal:2',
            'owner_earning' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
