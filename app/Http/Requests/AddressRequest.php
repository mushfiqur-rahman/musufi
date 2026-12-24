<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    use AddressRules;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return $this->addressRules() + [
            'label' => ['required', 'string', 'max:40'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
