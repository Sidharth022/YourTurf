<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TurfPricingRule extends Model
{
    protected $fillable = [
        'owner_id',
        'turf_id',
        'name',
        'day_type',
        'start_time',
        'end_time',
        'rate_30min',
        'priority',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rate_30min' => 'decimal:2',
            'priority' => 'integer',
            'is_active' => 'boolean',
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
}
