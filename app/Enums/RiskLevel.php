<?php

namespace App\Enums;

/** How BD Courier judges a phone number. See https://bdcourier.com/api-docs. */
enum RiskLevel: string
{
    case Safe = 'safe';
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Danger = 'danger';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Safe => 'Safe',
            self::Low => 'Low risk',
            self::Medium => 'Medium risk',
            self::High => 'High risk',
            self::Danger => 'Danger',
            self::Unknown => 'No history',
        };
    }

    public function advice(): string
    {
        return match ($this) {
            self::Safe, self::Low => 'Fine to send.',
            self::Medium => 'Confirm the order by phone first.',
            self::High => 'Ask for the delivery charge or the full price first.',
            self::Danger => 'Better not to send without full payment.',
            self::Unknown => 'No earlier parcels found. Confirm the order by phone first.',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Safe, self::Low => 'green',
            self::Medium => 'amber',
            self::High, self::Danger => 'red',
            self::Unknown => 'gray',
        };
    }
}
