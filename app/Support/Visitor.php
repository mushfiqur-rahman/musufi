<?php

namespace App\Support;

/** What we can tell about the browser that sent a request. */
final class Visitor
{
    /**
     * The part of an address that belongs to one connection. An IPv6 customer
     * gets billions of addresses, so only the first half (the /64) counts.
     */
    public static function network(?string $ip): ?string
    {
        $bytes = $ip === null ? false : @inet_pton($ip);
        if ($bytes === false) {
            return null;
        }

        return strlen($bytes) === 4 ? inet_ntop($bytes) : inet_ntop(substr($bytes, 0, 8).str_repeat("\0", 8));
    }

    /** The browser writes this text itself, so it can be broken or very long. */
    public static function cleanAgent(?string $agent): ?string
    {
        return blank($agent) ? null : mb_substr(mb_scrub($agent), 0, 255);
    }

    /** "Chrome on Android". Only a hint, because a browser can claim to be anything. */
    public static function device(?string $agent): string
    {
        if (blank($agent)) {
            return 'Unknown device';
        }
        $first = fn (array $names) => collect($names)->first(fn ($name, $sign) => str_contains($agent, $sign));
        $browser = $first(['FBAN' => 'Facebook app', 'FBAV' => 'Facebook app', 'Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung browser', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'CriOS' => 'Chrome', 'Safari' => 'Safari']);
        $system = $first(['Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Windows' => 'Windows', 'Mac OS' => 'Mac', 'Linux' => 'Linux']);

        return $browser && $system ? "{$browser} on {$system}" : ($browser ?? $system ?? 'Unknown device');
    }
}
