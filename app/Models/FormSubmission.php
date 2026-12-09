<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormSubmission extends Model
{
    protected $fillable = [
        'owner_id',
        'custom_form_id',
        'turf_id',
        'submitter_name',
        'submitter_email',
        'submitter_phone',
        'payload',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function customForm(): BelongsTo
    {
        return $this->belongsTo(CustomForm::class);
    }

    public function turf(): BelongsTo
    {
        return $this->belongsTo(Turf::class);
    }
}
