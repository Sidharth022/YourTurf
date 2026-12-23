<?php

namespace App\Http\Requests\Frontend;

class StoreTurfEnquiryRequest extends PublicEnquiryRequest
{
    public function rules(): array
    {
        return $this->baseRules();
    }
}
