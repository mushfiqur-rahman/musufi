<?php

namespace App\Http\Controllers\Auth;

use App\Actions\SignInWithoutPassword;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Rules\BangladeshiMobile;
use App\Services\PhoneCodes;
use App\Services\ProvenIdentity;
use App\Services\Sms;
use App\Support\Digits;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Sign in with a code sent to a mobile. A new number gets an account after giving a name. */
class PhoneSignInController extends Controller
{
    public function __construct(private readonly PhoneCodes $codes, private readonly ProvenIdentity $proven) {}

    public function send(Request $request, Sms $sms): RedirectResponse
    {
        abort_unless($sms->isReady(), 404);
        $phone = $request->input('phone');
        $request->merge(['phone' => Digits::phone(is_string($phone) ? $phone : null)]);
        $request->validate(['phone' => ['required', new BangladeshiMobile]]);

        // The answer is the same whether or not the number has an account.
        $problem = $this->codes->send($request, $request->input('phone'));

        return $problem === null
            ? redirect()->route('login.code')->with('success', __('We sent you a code.'))
            : back()->withInput()->withErrors(['phone' => $problem]);
    }

    public function code(Request $request): View|RedirectResponse
    {
        $phone = $this->codes->waitingFor($request);

        return $phone ? view('auth.code', compact('phone')) : redirect()->route('login');
    }

    public function check(Request $request, SignInWithoutPassword $signIn): Response
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20'], 'remember' => ['nullable', 'boolean']]);
        $phone = $this->codes->check($request, preg_replace('/\D/', '', Digits::toLatin($data['code'])));
        if ($phone === null) {
            ActivityLog::record('account.code_failed');
            $wrong = ['code' => __('This code is wrong or too old. Check it, or ask for a new one.')];

            return $this->codes->waitingFor($request)
                ? back()->withErrors($wrong)
                : redirect()->route('login')->withErrors(['phone' => $wrong['code']]);
        }
        if ($user = User::query()->where('verified_phone', $phone)->first()) {
            return $signIn->handle($request, $user, $request->boolean('remember'));
        }
        $this->proven->rememberPhone($phone);

        return redirect()->route('login.name');
    }

    public function name(): View|RedirectResponse
    {
        $phone = $this->proven->phone();

        return $phone ? view('auth.name', compact('phone')) : redirect()->route('login');
    }

    public function register(Request $request, SignInWithoutPassword $signIn): Response
    {
        $phone = $this->proven->phone();
        if ($phone === null) {
            return redirect()->route('login');
        }
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:80']]);
        // Pressing the button twice must not make two accounts. The number is also unique in the database.
        $user = User::query()->where('verified_phone', $phone)->first() ?? User::query()->forceCreate($data + ['phone' => $phone, 'verified_phone' => $phone]);
        if ($user->wasRecentlyCreated) {
            event(new Registered($user));
        }

        return $signIn->handle($request, $user);
    }
}
