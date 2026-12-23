<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    protected $fillable = [
        'owner_id',
        'subscription_id',
        'plan_id',
        'invoice_number',
        'transaction_id',
        'razorpay_order_id',
        'razorpay_subscription_id',
        'razorpay_invoice_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'amount',
        'gst_amount',
        'total_amount',
        'currency',
        'payment_method',
        'payment_type',
        'is_verification_fee',
        'status',
        'paid_at',
        'meta',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'is_verification_fee' => 'boolean',
            'paid_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
