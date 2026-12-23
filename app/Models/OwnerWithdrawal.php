<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OwnerWithdrawal extends Model
{
    protected $fillable = [
        'withdrawal_reference',
        'owner_id',
        'amount',
        'status',
        'bank_snapshot',
        'utr_number',
        'owner_notes',
        'admin_notes',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'bank_snapshot' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(OwnerWalletTransaction::class, 'withdrawal_id');
    }
}
