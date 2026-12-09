<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentGatewaySetting extends Model
{
    protected $fillable = [
        'provider',
        'display_name',
        'key_id',
        'key_secret',
        'webhook_secret',
        'mode',
        'is_active',
        'last_tested_at',
    ];

    protected $hidden = [
        'key_secret',
        'webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'key_secret' => 'encrypted',
            'webhook_secret' => 'encrypted',
            'is_active' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }
}
