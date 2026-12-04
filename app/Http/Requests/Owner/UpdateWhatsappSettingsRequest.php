<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWhatsappSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'whatsapp_phone_number_id' => ['required', 'string', 'max:120'],
            'whatsapp_waba_id' => ['required', 'string', 'max:120'],
            'whatsapp_access_token' => ['nullable', 'string', 'max:1000'],
            'whatsapp_verify_token' => ['nullable', 'string', 'max:120'],
            'whatsapp_enabled' => ['nullable', 'boolean'],
        ];
    }
}
