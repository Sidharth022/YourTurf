<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    public const TOPICS = [
        'list_turf' => 'Listing my turf',
        'pricing' => 'Pricing & plans',
        'booking_help' => 'Help with a booking',
        'payouts' => 'Payments & payouts',
        'partnership' => 'Partnership',
        'other' => 'Something else',
    ];

    public const STATUSES = ['new', 'read', 'replied', 'archived'];

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'topic',
        'message',
        'status',
        'ip_address',
        'user_agent',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topicLabel(): string
    {
        return self::TOPICS[$this->topic] ?? ucfirst(str_replace('_', ' ', (string) $this->topic));
    }

    public function markRead(): void
    {
        if ($this->status === 'new') {
            $this->forceFill(['status' => 'read', 'read_at' => now()])->save();
        }
    }
}
