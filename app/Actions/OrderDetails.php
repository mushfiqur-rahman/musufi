<?php

namespace App\Actions;

use App\Enums\PaymentMethod;

/** What PlaceOrder needs to know about the customer. Built from validated input only. */
final readonly class OrderDetails
{
    public function __construct(
        public string $name,
        public string $phone,
        public int $districtId,
        public int $upazilaId,
        public string $addressLine,
        public PaymentMethod $paymentMethod = PaymentMethod::Cod,
        public ?string $paymentRef = null,
        /** The name shown at checkout. */
        public ?string $paymentName = null,
        public ?string $couponCode = null,
        public ?string $customerNote = null,
        public ?string $adminNote = null,
        public string $source = 'web',
        public ?int $userId = null,
        public ?string $email = null,
        public ?string $ip = null,
        public ?string $userAgent = null,
        /** @var array<string, string>|null See App\Services\AdTracking. */
        public ?array $adIds = null,
    ) {}
}
