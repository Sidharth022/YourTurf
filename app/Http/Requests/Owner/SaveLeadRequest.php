<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        $ownerId = current_owner()?->id ?? 0;

        return [
            'turf_id' => [
                'nullable',
                Rule::exists('turfs', 'id')->where(fn ($q) => $q->where('owner_id', $ownerId)),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'sport_interest' => ['required', 'string', 'max:100'],
            'source' => ['required', 'string', 'max:100'],
            'stage' => ['nullable', 'in:new,contacted,interested,converted,lost'],
            'estimated_value' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'follow_up_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
