<?php

use App\Support\Digits;

if (! function_exists('num')) {
    /** Digits in the visitor's language. */
    function num(string|int|null $value): string
    {
        return app()->getLocale() === 'bn' ? Digits::toBangla((string) $value) : (string) $value;
    }
}

if (! function_exists('taka')) {
    function taka(int|string|null $amount): string
    {
        $amount = (int) $amount;

        return ($amount < 0 ? '-' : '').'৳'.num(Digits::group(abs($amount)));
    }
}
