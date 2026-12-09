<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TurfAddon extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'turf_id',
        'name',
        'category',
        'description',
        'price',
        'pricing_type',
        'max_quantity',
        'is_available',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'max_quantity' => 'integer',
            'is_available' => 'boolean',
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

    public function calculatePrice(int $quantity, int $slotCount, int $playerCount = 1): float
    {
        $qty = max(1, min($quantity, (int) ($this->max_quantity ?: 1)));
        $unit = (float) $this->price;

        return match ($this->pricing_type) {
            'per_slot' => round($unit * $slotCount * $qty, 2),
            'per_player' => round($unit * max(1, $playerCount) * $qty, 2),
            default => round($unit * $qty, 2),
        };
    }
}
