<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs a customer in after a mobile code or Google. Staff are sent back to the
 * password form, and two-step login is still asked for when it is on.
 */
class SignInWithoutPassword
{
    public function handle(Request $request, User $user, bool $remember = false): Response
    {
        if ($user->isStaff()) {
            return redirect()->route('login')->with('error', __('Please sign in with your email and password.'));
        }
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => $remember]);
            TwoFactorAuthenticationChallenged::dispatch($user);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return app(LoginResponse::class)->toResponse($request);
    }
}
