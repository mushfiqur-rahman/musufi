<?php

namespace App\Support;

class Digits
{
    private const BANGLA = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    public static function toBangla(string|int $value): string
    {
        return str_replace(range(0, 9), self::BANGLA, (string) $value);
    }

    public static function toLatin(string $value): string
    {
        return str_replace(self::BANGLA, array_map('strval', range(0, 9)), $value);
    }

    /** 1234567 becomes 12,34,567, as it is written in Bangladesh. */
    public static function group(int $value): string
    {
        $digits = (string) abs($value);
        $last = substr($digits, -3);
        $rest = substr($digits, 0, -3);
        $grouped = $rest === '' ? $last : preg_replace('/\B(?=(\d{2})+$)/', ',', $rest).','.$last;

        return ($value < 0 ? '-' : '').$grouped;
    }

    /** Turns "+880 1712-345678" or "০১৭১২৩৪৫৬৭৮" into 01712345678. */
    public static function phone(?string $value): string
    {
        $digits = preg_replace('/\D/', '', self::toLatin((string) $value));

        return preg_replace('/^(?:00)?880(?=1)/', '0', $digits);
    }
}
