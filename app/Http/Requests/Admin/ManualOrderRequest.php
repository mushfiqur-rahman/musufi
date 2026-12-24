<?php

namespace App\Http\Requests\Admin;

use App\Actions\OrderDetails;
use App\Http\Requests\AddressRules;
use App\Models\ProductVariant;
use App\Services\PaymentOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** An order that staff type in from a phone call or a Facebook message. */
class ManualOrderRequest extends FormRequest
{
    use AddressRules;

    public const SOURCES = ['phone' => 'Phone call', 'facebook' => 'Facebook', 'whatsapp' => 'WhatsApp', 'shop' => 'In person'];

    /** @return array<string, array<int, mixed>> */
    public function rules(PaymentOptions $options): array
    {
        return $this->addressRules() + [
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'source' => ['required', Rule::in(array_keys(self::SOURCES))],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:'.ProductVariant::MAX_QTY],
            'payment_method' => ['required', 'string', Rule::in(array_column($options->forStaff(), 'value'))],
            'payment_ref' => ['nullable', 'string', 'max:60'],
            'coupon' => ['nullable', 'string', 'max:30'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<int, int> variant id => quantity */
    public function quantities(): array
    {
        return collect($this->validated('items'))->mapWithKeys(fn ($i) => [(int) $i['variant_id'] => (int) $i['qty']])->all();
    }

    public function details(): OrderDetails
    {
        $option = collect(app(PaymentOptions::class)->forStaff())->firstOrFail('value', $this->validated('payment_method'));

        return new OrderDetails(
            name: $this->validated('name'),
            phone: $this->validated('phone'),
            districtId: (int) $this->validated('district_id'),
            upazilaId: (int) $this->validated('upazila_id'),
            addressLine: $this->validated('line'),
            paymentMethod: $option->method,
            paymentName: $option->label,
            paymentRef: $this->validated('payment_ref'),
            couponCode: $this->validated('coupon'),
            adminNote: $this->validated('admin_note'),
            source: $this->validated('source'),
            email: $this->validated('email'),
        );
    }
}
