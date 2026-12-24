<?php

use App\Enums\Service;
use App\Http\Middleware\AnswerInMarkdown;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SignOutBlockedUsers;
use App\Http\Middleware\UseShopName;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware(['web', 'auth'])->prefix('account')->name('account.')->group(base_path('routes/account.php'));
            Route::middleware(['web', 'auth', 'staff'])->prefix('admin')->name('admin.')->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            SetLocale::class,
            UseShopName::class,
            AuthenticateSession::class,
            SignOutBlockedUsers::class,
        ]);
        // Payment companies call these. They only make us ask the company, so a forged call does nothing.
        $middleware->validateCsrfTokens(except: ['pay/notify', 'pay/return/*']);
        // Written by Facebook's script, which cannot encrypt them. See App\Services\AdTracking.
        $middleware->encryptCookies(except: ['_fbp', '_fbc']);
        $middleware->alias(['staff' => EnsureStaff::class, 'markdown' => AnswerInMarkdown::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('account.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A form with a mistake comes back filled in, but never with a key in it.
        $exceptions->dontFlash(Service::secretFields());
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson());
    })->create();
