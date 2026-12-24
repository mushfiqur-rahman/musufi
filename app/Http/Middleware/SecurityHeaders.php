<?php

namespace App\Http\Middleware;

use App\Services\AdTracking;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser-side protection on every page. The content policy only runs scripts
 * and styles that we ship, so injected markup cannot run: keep it that way by
 * never adding inline event handlers or style="" attributes to views.
 */
class SecurityHeaders
{
    // Browsers lay out an XML file, such as the sitemap, with styles of their own. Nothing else may load in it.
    private const XML_POLICY = "default-src 'none'; style-src 'unsafe-inline'; img-src data:; base-uri 'none'; form-action 'none'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if (! app()->hasDebugModeEnabled() || ! $response->isServerError()) {
            $response->headers->set('Content-Security-Policy', str_starts_with((string) $response->headers->get('Content-Type'), 'application/xml')
                ? self::XML_POLICY
                : $this->policy($nonce, $request->attributes->getBoolean(AdTracking::ON_PAGE)));
        }

        return $response;
    }

    private function policy(string $nonce, bool $withAds): string
    {
        // Facebook's script, only on pages that load it: see App\Services\AdTracking.
        [$script, $pixel] = $withAds ? [' https://connect.facebook.net', ' https://www.facebook.com'] : ['', ''];
        // Only while `npm run dev` is running on a development computer.
        $dev = app()->isLocal() && Vite::isRunningHot() ? ' '.trim(file_get_contents(Vite::hotFile())) : '';
        $socket = $dev === '' ? '' : ' '.preg_replace('/^http/', 'ws', trim($dev));

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'{$script}{$dev}",
            "style-src 'self' 'nonce-{$nonce}'{$dev}".($dev === '' ? '' : " 'unsafe-inline'"),
            "img-src 'self' data:{$pixel}{$dev}",
            "font-src 'self'{$dev}",
            "connect-src 'self'{$script}{$pixel}{$dev}{$socket}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
