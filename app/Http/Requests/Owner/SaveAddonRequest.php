<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class SaveAddonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'turf_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:equipment,lighting,staffing,hospitality,other'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'pricing_type' => ['required', 'in:per_booking,per_slot,per_player'],
            'max_quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'is_available' => ['nullable', 'boolean'],
        ];
    }
}
