<?php

namespace App\Enums;

/**
 * The kinds of payment an order can have. An online one has the same value as
 * its company in App\Enums\Service. What a customer can choose right now comes
 * from App\Services\PaymentOptions.
 */
enum PaymentMethod: string
{
    case Cod = 'cod';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    /** Added by the owner, see App\Models\PaymentAccount. */
    case Account = 'account';
    case SslCommerz = 'sslcommerz';
    case PayStation = 'paystation';
    case AamarPay = 'aamarpay';
    case ShurjoPay = 'shurjopay';
    case BkashOnline = 'bkash_online';

    public function label(): string
    {
        if ($this->isOnline()) {
            return $this->service()->label();
        }

        return __(match ($this) {
            self::Cod => 'Cash on delivery',
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
            default => 'Other',
        });
    }

    /** At checkout, unless the owner wrote another name in Connections. */
    public function checkoutLabel(): string
    {
        return $this === self::BkashOnline ? __('Pay with bKash') : __('Pay online (bKash, Nagad or card)');
    }

    public function service(): ?Service
    {
        return Service::tryFrom($this->value);
    }

    /** What customers call the company. */
    public function company(): string
    {
        return $this === self::BkashOnline ? 'bKash' : $this->label();
    }

    /** Paid on the page of a payment company, which tells us by itself. */
    public function isOnline(): bool
    {
        return $this->service()?->gateway() !== null;
    }

    /** The customer sends the money first and types in the transaction ID. */
    public function needsReference(): bool
    {
        return $this !== self::Cod && ! $this->isOnline();
    }
}
