<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Guards everything under /admin. Customers get a 404, so the admin is not advertised. */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user?->isStaff(), 404);

        if (config('shop.require_staff_2fa') && ! $user->hasEnabledTwoFactorAuthentication()) {
            // That page is part of the shop, so the message uses the visitor's language, not the admin's English.
            $locale = $request->session()->get('locale', config('app.locale'));

            return redirect()->route('account.security')->with('error', __('Turn on two-step login to open the admin.', locale: $locale));
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
