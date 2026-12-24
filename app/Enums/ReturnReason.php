<?php

namespace App\Enums;

enum ReturnReason: string
{
    case Damaged = 'damaged';
    case WrongItem = 'wrong_item';
    case Quality = 'quality';
    case Missing = 'missing';
    case Other = 'other';

    public function label(): string
    {
        return __(match ($this) {
            self::Damaged => 'Broken or leaking',
            self::WrongItem => 'Wrong product sent',
            self::Quality => 'Not happy with the quality',
            self::Missing => 'Something is missing',
            self::Other => 'Another reason',
        });
    }
}
