<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class StoreSlotBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'turf_id' => ['required', 'integer'],
            'ground_id' => ['nullable', 'integer'],
            'block_date' => ['required', 'date'],
            'is_full_day' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'end_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
