<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserSessions
{
    /** Signs the user out on every device, except the current session when it is passed. */
    public function end(User $user, ?string $except = null): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->id)
                ->when($except, fn ($q) => $q->where('id', '!=', $except))->delete();
        }
    }
}
