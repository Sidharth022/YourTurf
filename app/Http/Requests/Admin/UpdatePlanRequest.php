<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $planId = $this->route('plan')?->id ?? $this->route('plan');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('plans', 'slug')->ignore($planId)],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'base_registration_price' => ['required', 'numeric', 'min:0'],
            'services_addon_price' => ['required', 'numeric', 'min:0'],
            'analytics_leads_addon_price' => ['required', 'numeric', 'min:0'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'yearly_price' => ['required', 'numeric', 'min:0'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'max_turfs' => ['required', 'integer', 'min:-1'],
            'max_grounds' => ['required', 'integer', 'min:-1'],
            'max_staff' => ['required', 'integer', 'min:-1'],
            'max_services' => ['required', 'integer', 'min:-1'],
            'highlights_text' => ['nullable', 'string'],
        ];
    }
}
