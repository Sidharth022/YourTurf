<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCustomFormRequest extends FormRequest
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
            'fields_json' => ['required', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
