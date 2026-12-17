<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'owner_id',
        'plan_id',
        'razorpay_subscription_id',
        'razorpay_plan_id',
        'razorpay_short_url',
        'billing_cycle',
        'auto_renew',
        'status',
        'amount_paid',
        'starts_at',
        'ends_at',
        'next_billing_at',
        'cancelled_at',
        'expiry_reminder_sent_at',
        'trial_ends_at',
        'assigned_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount_paid' => 'decimal:2',
            'auto_renew' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'next_billing_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expiry_reminder_sent_at' => 'datetime',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function isActiveOrTrialing(): bool
    {
        return in_array($this->status, ['active', 'trialing'], true)
            && (! $this->ends_at || $this->ends_at->isFuture());
    }
}
