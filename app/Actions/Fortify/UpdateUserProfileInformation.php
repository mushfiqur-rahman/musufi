<?php

namespace App\Actions\Fortify;

use App\Models\ActivityLog;
use App\Models\User;
use App\Rules\BangladeshiMobile;
use App\Support\Digits;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /** @param  array<string, mixed>  $input */
    public function update(User $user, array $input): void
    {
        $input['phone'] = Digits::phone(is_string($input['phone'] ?? null) ? $input['phone'] : null);
        $input['email'] = ($input['email'] ?? null) ?: null;
        $changesEmail = $user->email !== null && $input['email'] !== $user->email;

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => [$user->email === null ? 'nullable' : 'required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['required', new BangladeshiMobile],
            // The email address can reset the password, so changing it needs the password. An account without one has to choose one first.
            'current_password' => $changesEmail ? ['required', 'string', 'current_password:web'] : ['nullable'],
        ])->validateWithBag('updateProfileInformation');

        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']]);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        // A code to the old number must not open the account any more: numbers get new owners.
        if ($user->isDirty('phone') && $user->phone !== $user->verified_phone) {
            if (! $user->hasPassword() && $user->google_id === null) {
                throw ValidationException::withMessages(['phone' => __('You sign in with this number. Choose a password under "Password and security" before you change it.')])->errorBag('updateProfileInformation');
            }
            $user->verified_phone = null;
        }
        $changed = array_keys($user->getDirty());
        $user->save();
        if ($changed) {
            ActivityLog::record('account.profile_change', $user->signInName(), ['changed' => array_values(array_diff($changed, ['email_verified_at', 'verified_phone']))]);
        }
    }
}
