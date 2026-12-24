<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * Remembers for a short time that this visitor proved a phone number or a Google
 * account that no account uses yet. It is linked when they sign in to an account
 * with the same number or email, so nobody can prepare an account in someone
 * else's name and wait for them to walk into it.
 */
class ProvenIdentity
{
    private const MINUTES = 15;

    public function __construct(private readonly Session $session) {}

    public function rememberPhone(string $phone): void
    {
        $this->remember('proven_phone', ['phone' => $phone]);
    }

    public function rememberGoogle(string $id, string $email): void
    {
        $this->remember('proven_google', ['id' => $id, 'email' => $email]);
    }

    public function phone(): ?string
    {
        return $this->recall('proven_phone')['phone'] ?? null;
    }

    /** Called after every sign-in. Staff always use their password. */
    public function linkTo(User $user): void
    {
        $phone = $this->phone();
        $google = $this->recall('proven_google');
        $this->session->forget(['proven_phone', 'proven_google']);
        if ($user->isStaff()) {
            return;
        }
        if ($phone && $user->phone === $phone && $user->verified_phone === null && User::query()->where('verified_phone', $phone)->doesntExist()) {
            $user->forceFill(['verified_phone' => $phone]);
        }
        if ($google && $user->email === $google['email'] && $user->google_id === null && User::query()->where('google_id', $google['id'])->doesntExist()) {
            $user->forceFill(['google_id' => $google['id'], 'email_verified_at' => $user->email_verified_at ?? now()]);
        }
        $user->isDirty() && $user->save();
    }

    /** @param  array<string, string>  $what */
    private function remember(string $key, array $what): void
    {
        $this->session->put($key, $what + ['until' => now()->addMinutes(self::MINUTES)->timestamp]);
    }

    /** @return array<string, mixed>|null */
    private function recall(string $key): ?array
    {
        $found = $this->session->get($key);

        return $found && $found['until'] > now()->timestamp ? $found : null;
    }
}
