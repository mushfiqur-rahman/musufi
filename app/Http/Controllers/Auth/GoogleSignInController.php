<?php

namespace App\Http\Controllers\Auth;

use App\Actions\SignInWithoutPassword;
use App\Enums\Service;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Connections;
use App\Services\ProvenIdentity;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\Response;

class GoogleSignInController extends Controller
{
    /** Keys from Admin > Connections are used instead of the ones in .env. */
    public static function isReady(): bool
    {
        $connections = app(Connections::class);
        if ($connections->isReady(Service::Google)) {
            config([
                'services.google.client_id' => $connections->get(Service::Google, 'client_id'),
                'services.google.client_secret' => $connections->get(Service::Google, 'client_secret'),
            ]);
        }

        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): Response
    {
        return self::isReady() ? Socialite::driver('google')->redirect() : $this->refuse(__('Google sign-in is not set up yet.'));
    }

    public function callback(Request $request, SignInWithoutPassword $signIn, ProvenIdentity $proven): Response
    {
        abort_unless(self::isReady(), 404);
        if (! $request->filled('code')) {
            return $this->refuse(__('Google sign-in was cancelled.'));
        }
        try {
            $google = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return $this->refuse(__('Google sign-in did not work. Please try again.'));
        } catch (GuzzleException $e) {
            report($e);

            return $this->refuse(__('Google sign-in did not work. Please try again.'));
        }

        $id = (string) $google->getId();
        $email = mb_strtolower((string) $google->getEmail());
        if ($id === '' || $email === '' || ($google->getRaw()['email_verified'] ?? false) !== true) {
            return $this->refuse(__('Google has not confirmed your email address, so we cannot use it.'));
        }

        $user = User::query()->where('google_id', $id)->first();
        if ($user === null && $known = User::query()->where('email', $email)->first()) {
            // Anyone can register with someone else's email. Only link an address that its owner has confirmed.
            if ($known->email_verified_at === null && ! $known->isStaff()) {
                $proven->rememberGoogle($id, $email);

                return $this->refuse(__('You already have an account with this email. Sign in with your password once, and Google will work from then on. If you do not know the password, choose a new one with "Forgot your password?".'));
            }
            $user = $known;
            if (! $known->isStaff() && $known->google_id === null) {
                $known->forceFill(['google_id' => $id])->save();
            }
        }
        if ($user === null) {
            $user = User::query()->forceCreate([
                'name' => Str::limit(trim((string) $google->getName()) ?: Str::before($email, '@'), 80, ''),
                'email' => $email, 'email_verified_at' => now(), 'google_id' => $id,
            ]);
            event(new Registered($user));
        }

        return $signIn->handle($request, $user);
    }

    private function refuse(string $why): RedirectResponse
    {
        return redirect()->route('login')->with('error', $why);
    }
}
