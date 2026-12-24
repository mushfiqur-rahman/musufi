<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Rules\BangladeshiMobile;
use App\Support\Digits;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /** @param  array<string, mixed>  $input */
    public function create(array $input): User
    {
        $input['phone'] = Digits::phone(is_string($input['phone'] ?? null) ? $input['phone'] : null);

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', new BangladeshiMobile],
            'password' => $this->passwordRules(),
        ])->validate();

        return User::query()->create($data);
    }
}
