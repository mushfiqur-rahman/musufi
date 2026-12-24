<?php

namespace App\Support;

use App\Enums\PaymentMethod;

/** One line under "How will you pay?". Made by App\Services\PaymentOptions. */
final readonly class PaymentOption
{
    public function __construct(
        /** What the form sends. */
        public string $value,
        public string $label,
        public PaymentMethod $method,
        /** Where to send the money, for a method without a payment company. */
        public ?string $number = null,
        public ?string $details = null,
    ) {}
}
