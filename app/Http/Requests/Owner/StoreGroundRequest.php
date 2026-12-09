<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class StoreGroundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sport_type' => ['required', 'string', 'max:100'],
            'surface_type' => ['required', 'string', 'max:100'],
            'size_label' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:2', 'max:200'],
            'slot_rate_30min' => ['required', 'numeric', 'min:0', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
