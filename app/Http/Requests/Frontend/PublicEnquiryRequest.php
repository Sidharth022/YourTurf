<?php

namespace App\Http\Requests\Frontend;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared server-side rules for public (guest-facing) enquiry forms.
 *
 * Mirrors the jQuery Validation rules in public/assets/js/ajax-forms.js so the
 * browser and the server report the same messages. AJAX requests receive a 422
 * JSON payload automatically; normal posts are redirected back with errors.
 */
abstract class PublicEnquiryRequest extends FormRequest
{
    public const NAME_PATTERN = "/^[\pL][\pL\s.'\-]*$/u";

    public const PHONE_PATTERN = '/^\+?[0-9]{7,15}$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = (string) $this->input('phone', '');

        $this->merge([
            'name' => preg_replace('/\s+/u', ' ', trim((string) $this->input('name', ''))),
            'email' => mb_strtolower(trim((string) $this->input('email', ''))),
            // Accept "+91 98765-43210" / "(079) 2345 6789" and store digits only.
            'phone' => $phone === '' ? null : preg_replace('/[\s\-().]/', '', $phone),
            'message' => trim((string) $this->input('message', '')),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function baseRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120', 'regex:'.self::NAME_PATTERN],
            'email' => ['required', 'string', 'email:rfc', 'max:160'],
            'phone' => ['nullable', 'string', 'regex:'.self::PHONE_PATTERN],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            // Honeypot: hidden from people, filled in by most spam bots.
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your full name.',
            'name.min' => 'Name must be at least 2 characters.',
            'name.max' => 'Name may not be longer than 120 characters.',
            'name.regex' => 'Name can only contain letters, spaces, dots, apostrophes and hyphens.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'Email may not be longer than 160 characters.',
            'phone.regex' => 'Enter a valid phone number, e.g. +91 98765 43210.',
            'message.required' => 'Please write your message.',
            'message.min' => 'Message must be at least 10 characters.',
            'message.max' => 'Message may not be longer than 2,000 characters.',
            'website.prohibited' => 'Your enquiry could not be sent. Please try again.',
        ];
    }
}
