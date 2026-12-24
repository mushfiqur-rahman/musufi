<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uses the language the visitor picked, if the shop offers it. The admin is always in English. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*')) {
            app()->setLocale('en');

            return $next($request);
        }
        $locale = $request->session()->get('locale');
        if (is_string($locale) && array_key_exists($locale, config('shop.locales'))) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
