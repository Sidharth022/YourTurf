<?php

namespace App\Http\Requests\Owner;

use App\Support\PolicyHtmlSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOwnerPoliciesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isOwner();
    }

    public function rules(): array
    {
        $max = PolicyHtmlSanitizer::MAX_INPUT_LENGTH;

        return [
            'terms_conditions' => ['nullable', 'string', "max:{$max}"],
            'privacy_policy' => ['nullable', 'string', "max:{$max}"],
            'refund_policy' => ['nullable', 'string', "max:{$max}"],
        ];
    }

    public function attributes(): array
    {
        return [
            'terms_conditions' => 'Terms & Conditions',
            'privacy_policy' => 'Privacy Policy',
            'refund_policy' => 'Refund & Return Policy',
        ];
    }

    public function messages(): array
    {
        return [
            '*.max' => 'The :attribute is too long. Please keep it under ' . number_format(PolicyHtmlSanitizer::MAX_INPUT_LENGTH) . ' characters.',
        ];
    }
}
