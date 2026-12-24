<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\User;
use App\Services\Cart;
use App\Services\Connections;
use App\Services\ShopSettings;
use App\View\Composers\AdminLayoutComposer;
use App\View\Composers\StoreLayoutComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ShopSettings::class);
        $this->app->scoped(Connections::class);
        $this->app->scoped(Cart::class, fn ($app) => new Cart($app['session.store']));
    }

    public function boot(): void
    {
        // Lazy loading, unknown attributes and silently dropped input fail loudly while developing.
        Model::shouldBeStrict(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        if (filled($proxies = config('shop.trusted_proxies'))) {
            TrustProxies::at($proxies);
        }

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->numbers()->uncompromised()
            : Password::min(10)->letters()->numbers());

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->allows($permission));
        }

        View::composer('components.layouts.store', StoreLayoutComposer::class);
        View::composer('components.layouts.admin', AdminLayoutComposer::class);

        $this->configureRateLimits();
    }

    private function configureRateLimits(): void
    {
        // Phone networks in Bangladesh share IP addresses, so the per-IP limits are not very tight.
        RateLimiter::for('checkout', fn (Request $r) => Limit::perMinutes(10, 8)->by($r->ip()));
        RateLimiter::for('quote', fn (Request $r) => Limit::perMinute(40)->by($r->session()->getId().$r->ip()));
        RateLimiter::for('track', fn (Request $r) => Limit::perMinutes(10, 20)->by($r->ip()));
        RateLimiter::for('sign-in', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
        RateLimiter::for('pay', fn (Request $r) => Limit::perMinute(20)->by($r->ip()));
        // Servers of payment companies. Each call makes us ask the company once, so there is a limit all the same.
        RateLimiter::for('pay-notify', fn (Request $r) => Limit::perMinute(120)->by($r->ip()));
        // AI companies ask for many people from a few addresses.
        RateLimiter::for('agents', fn (Request $r) => Limit::perMinute(120)->by($r->ip()));
        RateLimiter::for('forms', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));
    }
}
