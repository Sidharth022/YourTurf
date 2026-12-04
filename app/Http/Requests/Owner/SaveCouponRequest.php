<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $ownerId = current_owner()?->id ?? 0;
        $couponId = $this->route('coupon')?->id;

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('coupons', 'code')
                    ->where(fn ($q) => $q->where('owner_id', $ownerId)->whereNull('deleted_at'))
                    ->ignore($couponId),
            ],
            'title' => ['nullable', 'string', 'max:255'],
            'discount_type' => ['required', 'in:percent,flat'],
            'discount_value' => [
                'required',
                'numeric',
                'min:1',
                'max:' . ($this->input('discount_type') === 'percent' ? 100 : 100000),
            ],
            'min_order_amount' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
