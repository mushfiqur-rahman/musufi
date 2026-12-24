<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // The box takes an email address or a phone number.
        Fortify::authenticateUsing(fn (Request $request) => User::query()->forSignIn((string) $request->input('email'))->get()
            ->first(fn (User $user) => Auth::getProvider()->validateCredentials($user, ['password' => $request->input('password')])));

        Fortify::loginView('auth.login');
        Fortify::registerView('auth.register');
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::confirmPasswordView('auth.confirm-password');
        Fortify::twoFactorChallengeView('auth.two-factor-challenge');

        $this->sendStaffToAdmin(LoginResponse::class);
        $this->sendStaffToAdmin(TwoFactorLoginResponse::class);

        // Per account and address, and also per address, so one computer cannot try many accounts.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(User::cleanSignIn(is_string($request->input('email')) ? $request->input('email') : '').'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by($request->session()->get('login.id')));
    }

    private function sendStaffToAdmin(string $contract): void
    {
        $this->app->singleton($contract, fn () => new class implements LoginResponse, TwoFactorLoginResponse
        {
            public function toResponse($request)
            {
                /** @var User $user */
                $user = $request->user();

                return redirect()->intended(route($user->isStaff() ? 'admin.dashboard' : 'account.dashboard'));
            }
        });
    }
}
