<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ProvenIdentity;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Laravel\Fortify\Events\PasswordUpdatedViaController;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/** Writes sign-ins and account changes to the activity log. Laravel finds each handle method by its event. */
class RecordAccountActivity
{
    public function handleLogin(Login $event): void
    {
        app(ProvenIdentity::class)->linkTo($event->user);
        $this->record('account.sign_in', $event->user);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user) {
            $this->record('account.sign_out', $event->user);
        }
    }

    /** Unknown names are not written down: people sometimes type their password in that box. */
    public function handleFailed(Failed $event): void
    {
        $user = $event->user ?? User::query()->forSignIn((string) ($event->credentials['email'] ?? ''))->first();
        $user
            ? $this->record('account.sign_in_failed', $user)
            : ActivityLog::record('account.sign_in_failed', 'Unknown account');
    }

    public function handleRegistered(Registered $event): void
    {
        $this->record('account.register', $event->user);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->record('account.password_reset', $event->user);
    }

    public function handlePasswordUpdated(PasswordUpdatedViaController $event): void
    {
        $this->record('account.password_change', $event->user);
    }

    public function handleTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->record('account.two_step_on', $event->user);
    }

    public function handleTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        $this->record('account.two_step_off', $event->user);
    }

    public function handleTwoFactorFailed(TwoFactorAuthenticationFailed $event): void
    {
        $this->record('account.two_step_failed', $event->user);
    }

    private function record(string $action, User $user): void
    {
        ActivityLog::record($action, $user->signInName(), user: $user);
    }
}
