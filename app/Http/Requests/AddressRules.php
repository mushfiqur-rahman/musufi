<?php

namespace App\Http\Requests;

use App\Rules\BangladeshiMobile;
use App\Support\Digits;
use App\Support\Geo;
use Illuminate\Validation\Validator;

/** Name, phone and address fields, shared by checkout, saved addresses and manual orders. */
trait AddressRules
{
    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');
        $this->merge(['phone' => Digits::phone(is_string($phone) ? $phone : null)]);
    }

    /** @return array<string, array<int, mixed>> */
    protected function addressRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', new BangladeshiMobile],
            'district_id' => ['required', 'integer'],
            'upazila_id' => ['required', 'integer'],
            'line' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['district_id', 'upazila_id'])) {
                return;
            }
            if (! app(Geo::class)->isValid($this->integer('district_id'), $this->integer('upazila_id'))) {
                $validator->errors()->add('upazila_id', __('Choose your upazila or thana again.'));
            }
        }];
    }
}
