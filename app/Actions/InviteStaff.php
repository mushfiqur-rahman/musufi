<?php

namespace App\Actions;

use App\Models\User;
use App\Services\UserSessions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Gives someone a staff role and returns a one-time link where they choose a
 * password. If the email already has an account, every old way to sign in to it
 * stops working: anyone could have registered that address, and
 * only the person holding the link may become staff.
 */
class InviteStaff
{
    public function __construct(private readonly UserSessions $sessions) {}

    public function handle(string $name, string $email, string $role): string
    {
        $user = DB::transaction(function () use ($name, $email, $role) {
            $user = User::query()->firstOrNew(['email' => $email]);
            $user->forceFill([
                'name' => $name,
                'password' => Str::random(60),
                'role' => $role,
                'verified_phone' => null,
                'google_id' => null,
                'blocked_at' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
            $this->sessions->end($user);

            return $user;
        });

        return route('password.reset', ['token' => Password::createToken($user), 'email' => $user->email]);
    }
}
