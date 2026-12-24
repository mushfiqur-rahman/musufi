<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\UserSessions;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class UpdateUserPassword implements UpdatesUserPasswords
{
    use PasswordValidationRules;

    public function __construct(private readonly UserSessions $sessions) {}

    /** @param  array<string, string>  $input */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            // Accounts made with a mobile code or Google have none yet.
            'current_password' => $user->hasPassword() ? ['required', 'string', 'current_password:web'] : ['exclude'],
            'password' => $this->passwordRules(),
        ])->validateWithBag('updatePassword');

        $user->forceFill(['password' => $input['password']])->save();
        $this->sessions->end($user, except: session()->getId());
    }
}
