<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ground extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'turf_id',
        'name',
        'slug',
        'sport_type',
        'surface_type',
        'size_label',
        'capacity',
        'slot_rate_30min',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'slot_rate_30min' => 'decimal:2',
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
