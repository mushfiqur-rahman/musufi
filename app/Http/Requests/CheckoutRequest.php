<?php

namespace App\Http\Requests;

use App\Actions\OrderDetails;
use App\Services\AdTracking;
use App\Services\PaymentOptions;
use App\Support\PaymentOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    use AddressRules;

    /** @return array<string, array<int, mixed>> */
    public function rules(PaymentOptions $options): array
    {
        $options = collect($options->all());

        return $this->addressRules() + [
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'payment_method' => ['required', 'string', Rule::in($options->pluck('value'))],
            'payment_ref' => ['nullable', Rule::requiredIf(fn () => $options->contains(fn (PaymentOption $o) => $o->value === $this->input('payment_method') && $o->method->needsReference())), 'string', 'alpha_num:ascii', 'min:6', 'max:30'],
            'coupon' => ['nullable', 'string', 'max:30'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** A hidden field that people never see. Only bots fill it in. */
    public function looksAutomated(): bool
    {
        return $this->filled('website');
    }

    public function details(): OrderDetails
    {
        $option = collect(app(PaymentOptions::class)->all())->firstOrFail('value', $this->validated('payment_method'));

        return new OrderDetails(
            name: $this->validated('name'),
            phone: $this->validated('phone'),
            districtId: (int) $this->validated('district_id'),
            upazilaId: (int) $this->validated('upazila_id'),
            addressLine: $this->validated('line'),
            paymentMethod: $option->method,
            paymentName: $option->label,
            paymentRef: $option->method->needsReference() ? $this->validated('payment_ref') : null,
            couponCode: $this->validated('coupon'),
            customerNote: $this->validated('note'),
            userId: $this->user()?->id,
            email: $this->validated('email'),
            ip: $this->ip(),
            userAgent: $this->userAgent(),
            adIds: app(AdTracking::class)->idsForOrder($this),
        );
    }
}
