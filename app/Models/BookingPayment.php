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
<<<<<<< HEAD
        'amount',
        'method',
=======
        'gateway_signature',
        'amount',
        'method',
        'gateway_method',
>>>>>>> b3fb39d (Changes)
        'payment_kind',
        'status',
        'paid_at',
        'notes',
<<<<<<< HEAD
=======
        'failure_reason',
>>>>>>> b3fb39d (Changes)
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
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
