<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** 01 followed by an operator digit and eight more. Clean the input with Digits::phone() first. */
class BangladeshiMobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^01[3-9]\d{8}$/D', $value)) {
            $fail(__('Enter an 11-digit mobile number, like 01712345678.'));
        }
    }
}
