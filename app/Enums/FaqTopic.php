<?php

namespace App\Enums;

/** The headings of the questions page, in the order they are shown. */
enum FaqTopic: string
{
    case Ordering = 'ordering';
    case Delivery = 'delivery';
    case Payment = 'payment';
    case Returns = 'returns';
    case Products = 'products';
    case Account = 'account';

    public function label(): string
    {
        return match ($this) {
            self::Ordering => __('Ordering'),
            self::Delivery => __('Delivery'),
            self::Payment => __('Payment'),
            self::Returns => __('Returns and refunds'),
            self::Products => __('Our products'),
            self::Account => __('Your account'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $t) => [$t->value, $t->label()], self::cases()), 1, 0);
    }
}
