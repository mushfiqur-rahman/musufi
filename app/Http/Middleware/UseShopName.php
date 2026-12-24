<?php

namespace App\Http\Middleware;

use App\Services\ShopSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The name the owner chose is used everywhere: page titles, emails, invoices and structured data. */
class UseShopName
{
    public function __construct(private readonly ShopSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (filled($name = $this->settings->get('brand.name'))) {
            config(['app.name' => $name, 'mail.from.name' => $name]);
        }

        return $next($request);
    }
}
