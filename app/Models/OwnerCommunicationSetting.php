<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnerCommunicationSetting extends Model
{
    protected $fillable = [
        'owner_id',
        'email_provider',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'smtp_username',
        'smtp_password',
        'from_name',
        'from_email',
        'email_enabled',
        'whatsapp_phone_number_id',
        'whatsapp_waba_id',
        'whatsapp_access_token',
        'whatsapp_verify_token',
        'whatsapp_enabled',
    ];

    protected function casts(): array
    {
        return [
            'smtp_password' => 'encrypted',
            'whatsapp_access_token' => 'encrypted',
            'email_enabled' => 'boolean',
            'whatsapp_enabled' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }
}
