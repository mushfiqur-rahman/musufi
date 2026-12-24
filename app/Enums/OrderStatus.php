<?php

namespace App\Enums;

enum OrderStatus: string
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __(match ($this) {
            self::New => 'Waiting for confirmation',
            self::Confirmed => 'Confirmed',
            self::Packed => 'Packed',
            self::Shipped => 'Given to courier',
            self::OnTheWay => 'On the way',
            self::Delivered => 'Delivered',
            self::Returned => 'Returned',
            self::Cancelled => 'Cancelled',
        });
    }

    public function icon(): string
    {
        return match ($this) {
            self::New => 'fa-clock',
            self::Confirmed => 'fa-phone',
            self::Packed => 'fa-box',
            self::Shipped => 'fa-warehouse',
            self::OnTheWay => 'fa-truck-fast',
            self::Delivered => 'fa-circle-check',
            self::Returned => 'fa-rotate-left',
            self::Cancelled => 'fa-ban',
        };
    }

    /** Badge colour, see x-badge. */
    public function tone(): string
    {
        return match ($this) {
            self::New => 'amber',
            self::Confirmed, self::Packed => 'blue',
            self::Shipped, self::OnTheWay => 'violet',
            self::Delivered => 'green',
            self::Returned, self::Cancelled => 'red',
        };
    }

    /** @return list<self> Steps an order may move to from here. */
    public function next(): array
    {
        return match ($this) {
            self::New => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Packed, self::Shipped, self::Cancelled],
            self::Packed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::OnTheWay, self::Delivered, self::Returned],
            self::OnTheWay => [self::Delivered, self::Returned],
            self::Delivered => [self::Returned],
            self::Returned, self::Cancelled => [],
        };
    }

    public function canBecome(self $status): bool
    {
        return in_array($status, $this->next(), true);
    }

    /** @return list<self> The normal path, shown as the tracking timeline. */
    public static function journey(): array
    {
        return [self::New, self::Confirmed, self::Packed, self::Shipped, self::OnTheWay, self::Delivered];
    }

    /** @return list<string> Statuses that do not count as a sale. */
    public static function lost(): array
    {
        return [self::Cancelled->value, self::Returned->value];
    }
}
