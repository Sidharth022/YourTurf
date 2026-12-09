<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class StoreManualBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'turf_id' => ['required', 'integer'],
            'ground_id' => ['nullable', 'integer'],
            'turf_category_id' => ['nullable', 'integer'],
            'sport_name' => ['nullable', 'string', 'max:100'],
            'booking_date' => ['required', 'date'],
            'slot_keys' => ['required', 'array', 'min:1'],
            'slot_keys.*' => ['string', 'max:20'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'player_count' => ['nullable', 'integer', 'min:1', 'max:200'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'manual_payment_status' => ['required', 'in:paid_offline,partial_offline,unpaid'],
            'manual_payment_method' => ['nullable', 'in:offline_cash,offline_upi,bank_transfer'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
