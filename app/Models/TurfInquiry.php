<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TurfInquiry extends Model
{
    use HasFactory;

    protected $fillable = [
        'turf_id',
        'owner_id',
        'name',
        'email',
        'phone',
        'message',
        'status',
    ];

    public function turf(): BelongsTo
    {
        return $this->belongsTo(Turf::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }
}
