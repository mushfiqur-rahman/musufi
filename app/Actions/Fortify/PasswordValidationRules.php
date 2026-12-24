<?php

namespace App\Actions\Fortify;

use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /** @return array<int, mixed> */
    protected function passwordRules(): array
    {
        // bcrypt only looks at the first 72 bytes.
        return ['required', 'string', 'max:72', Password::default(), 'confirmed'];
    }
}
