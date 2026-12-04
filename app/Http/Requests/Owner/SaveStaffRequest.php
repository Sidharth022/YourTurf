<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        $ownerId = current_owner()?->id ?? 0;

        return [
            'name' => ['required', 'string', 'max:255'],
            'role_title' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'turf_id' => [
                'nullable',
                Rule::exists('turfs', 'id')->where(fn ($q) => $q->where('owner_id', $ownerId)),
            ],
            'turf_ids' => ['nullable', 'array'],
            'turf_ids.*' => ['integer'],
            'shift_label' => ['required', 'string', 'max:100'],
            'shift_start' => ['nullable', 'string', 'max:10'],
            'shift_end' => ['nullable', 'string', 'max:10'],
            'working_days' => ['nullable', 'array'],
            'working_days.*' => ['string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
