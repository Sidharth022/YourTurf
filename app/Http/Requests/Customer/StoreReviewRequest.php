<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCustomer() ?? false;
    }

    public function rules(): array
    {
        return [
            'turf_id' => [
                'required',
                Rule::exists('turfs', 'id')->where(fn ($q) => $q->where('status', 'approved')->whereNull('deleted_at')),
            ],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:120'],
            'comment' => ['required', 'string', 'min:10', 'max:1500'],
            'match_date' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }
}
