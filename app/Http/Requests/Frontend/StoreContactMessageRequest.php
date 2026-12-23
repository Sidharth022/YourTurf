<?php

namespace App\Http\Requests\Frontend;

use App\Models\ContactMessage;
use Illuminate\Validation\Rule;

class StoreContactMessageRequest extends PublicEnquiryRequest
{
    public function rules(): array
    {
        return $this->baseRules() + [
            'topic' => ['required', 'string', Rule::in(array_keys(ContactMessage::TOPICS))],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'topic.required' => 'Please choose what your enquiry is about.',
            'topic.in' => 'Please choose a valid enquiry topic.',
        ];
    }
}
