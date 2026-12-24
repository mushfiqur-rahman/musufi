<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\UserSessions;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    public function __construct(private readonly UserSessions $sessions) {}

    /** @param  array<string, string>  $input */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, ['password' => $this->passwordRules()])->validate();

        // The reset link proved who owns the mailbox. If that was never proven before, someone else may
        // have made the account with this address, so their phone and Google no longer open it.
        if ($user->email_verified_at === null) {
            $user->forceFill(['verified_phone' => null, 'google_id' => null]);
        }
        $user->forceFill(['password' => $input['password'], 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        $this->sessions->end($user);
    }
}
