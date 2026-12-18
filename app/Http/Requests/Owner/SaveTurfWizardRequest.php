<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class SaveTurfWizardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        $isSubmit = $this->input('save_action', 'submit') === 'submit';

        return array_merge([
            'save_action' => ['nullable', 'in:draft,submit'],
            'wizard_step' => ['nullable', 'integer', 'min:1', 'max:6'],

            // Step 1: Business Profile Sync
            'business_name' => [$isSubmit ? 'required' : 'nullable', 'string', 'max:255'],
            'business_email' => ['nullable', 'email', 'max:255'],
            'business_phone' => ['nullable', 'string', 'max:30'],
            'business_city' => ['nullable', 'string', 'max:100'],
            'business_state' => ['nullable', 'string', 'max:100'],
            'business_address' => ['nullable', 'string', 'max:1000'],

            // Step 2: Turf & Venue Info
            'name' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'address' => [$isSubmit ? 'required' : 'nullable', 'string', 'max:1000'],
            'city' => [$isSubmit ? 'required' : 'nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'map_link' => ['nullable', 'url', 'max:500'],
            'ground_type' => ['required', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:2', 'max:200'],
            'sports' => ['nullable', 'array'],
            'sports.*' => ['string', 'max:60'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer'],
            'sport_rules' => ['nullable', 'array'],
            'sport_rules.*' => ['nullable', 'integer', 'min:2', 'max:200'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:60'],

            // Step 3: Operating Hours
            'open_247' => ['nullable', 'boolean'],
            'weekly_hours' => ['nullable', 'array'],
            'weekly_hours.*.open' => ['nullable', 'string', 'regex:/^(?:[01]?\d|2[0-3])(?:[:.][0-5]\d)?$/'],
            'weekly_hours.*.close' => ['nullable', 'string', 'regex:/^(?:(?:[01]?\d|2[0-3])(?:[:.][0-5]\d)?|24(?:[:.]00)?)$/'],
            'closed_dates_json' => ['nullable', 'string'],

            // Step 4: Pricing Per 30-Min Slot
            'base_rate_30min' => [$isSubmit ? 'required' : 'nullable', 'numeric', 'min:0', 'max:100000'],
            'peak_rate_30min' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'weekend_rate_30min' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'peak_start_hour' => ['nullable', 'integer', 'min:0', 'max:23'],
            'peak_end_hour' => ['nullable', 'integer', 'min:0', 'max:24'],
            'special_discount_percent' => ['nullable', 'integer', 'min:0', 'max:90'],
            'special_offer_rule' => ['nullable', 'string', 'max:255'],

            // Step 5: Booking & Cancellation Rules
            'advance_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'on_arrival_min_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'cancellation_hours' => ['nullable', 'integer', 'min:0', 'max:168'],
            'max_advance_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'min_slots' => ['nullable', 'integer', 'min:1', 'max:12'],
            'slot_interval_minutes' => ['nullable', 'integer', 'in:30,60,90,120,150,180,240'],
            'min_booking_minutes' => ['nullable', 'integer', 'min:30', 'max:480'],
            'hold_minutes' => ['nullable', 'integer', 'min:3', 'max:30'],
            'auto_confirm' => ['nullable', 'boolean'],
            'booking_rules_text' => ['nullable', 'string', 'max:3000'],
            'cancellation_policy' => ['nullable', 'string', 'max:3000'],
            'online_payment_enabled' => ['nullable', 'boolean'],
            'offline_payment_enabled' => ['nullable', 'boolean'],
        ], UpdateTurfCustomizationRequest::customizationRules());
    }

    public function messages(): array
    {
        return [
            'weekly_hours.*.open.regex' => 'Opening times must be in 24-hour HH:MM format, e.g. 06:00.',
            'weekly_hours.*.close.regex' => 'Closing times must be in 24-hour HH:MM format, e.g. 23:00, 02:00 or 24:00.',
        ];
    }
}
