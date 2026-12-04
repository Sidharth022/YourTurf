<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory, SoftDeletes;

    public const STAGES = ['new', 'contacted', 'interested', 'converted', 'lost'];

    protected $fillable = [
        'owner_id',
        'turf_id',
        'name',
        'phone',
        'email',
        'sport_interest',
        'source',
        'stage',
        'estimated_value',
        'follow_up_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'estimated_value' => 'decimal:2',
            'follow_up_date' => 'date',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function turf(): BelongsTo
    {
        return $this->belongsTo(Turf::class);
    }

    public function leadNotes(): HasMany
    {
        return $this->hasMany(LeadNote::class)->latest('id');
    }
}
