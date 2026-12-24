<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Shows the forms. Fortify handles what they submit, see App\Actions\Fortify. */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function security(Request $request): View
    {
        $confirmed = $request->session()->get('auth.password_confirmed_at', 0) > time() - config('auth.password_timeout', 10800);

        return view('account.security', ['user' => $request->user(), 'passwordConfirmed' => $confirmed]);
    }
}
