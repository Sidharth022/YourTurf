<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveServiceRequest extends FormRequest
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
                'required',
                Rule::exists('turfs', 'id')->where(fn ($q) => $q->where('owner_id', $ownerId)),
            ],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'duration_minutes' => [
                'required',
                'integer',
                'min:30',
                'max:720',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ((int) $value % 30 !== 0) {
                        $fail('Service duration must be a multiple of 30 minutes.');
                    }
                },
            ],
            'price' => ['required', 'numeric', 'min:0', 'max:200000'],
            'status' => ['required', 'in:published,draft'],
            'is_featured' => ['nullable', 'boolean'],
        ];
    }
}
