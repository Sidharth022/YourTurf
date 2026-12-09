<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCustomer() ?? false;
    }

    public function rules(): array
    {
        return [
            'turf_id' => [
                'nullable',
                Rule::exists('turfs', 'id')->where(fn ($q) => $q->whereNull('deleted_at')),
            ],
            'subject' => ['required', 'string', 'min:4', 'max:200'],
            'category' => ['required', 'in:Booking Issue,Payment Issue,Refund Request,Venue Feedback,Technical Issue,Other'],
            'priority' => ['required', 'in:low,normal,high'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }
}
