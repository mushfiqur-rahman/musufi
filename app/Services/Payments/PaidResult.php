<?php

namespace App\Services\Payments;

/** What a payment company says about a payment that has been made. */
final readonly class PaidResult
{
    public function __construct(
        public string $trxId,
        public float $amount,
        /** Such as "bKash" or "VISA". */
        public string $method = '',
        /** Something staff should look at before they send the order. */
        public ?string $warning = null,
    ) {}
}
