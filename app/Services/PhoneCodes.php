<?php

namespace App\Services;

use App\Support\Visitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Six-digit codes that prove a visitor holds a phone. A code only works in the
 * browser that asked for it, for a few minutes and a few tries. Every message
 * costs money, so sending is limited per number, per address and for the shop.
 */
class PhoneCodes
{
    private const SESSION_KEY = 'phone_code';

    public const MINUTES = 5;

    private const TRIES = 5;

    private const WAIT_SECONDS = 60;

    private const PER_ADDRESS_PER_HOUR = 20;

    public function __construct(private readonly Sms $sms, private readonly ShopSettings $settings) {}

    /** @return string|null What went wrong, or null when the code is on its way. */
    public function send(Request $request, string $phone): ?string
    {
        $wait = "code-wait:{$phone}";
        if (RateLimiter::hit($wait, self::WAIT_SECONDS) > 1) {
            return __('Please wait :seconds seconds before asking for another code.', ['seconds' => num(max(1, RateLimiter::availableIn($wait)))]);
        }
        $network = Visitor::network($request->ip()) ?? 'unknown';
        // Counted first and compared after, so requests sent at the same moment cannot slip through.
        $tooMany = RateLimiter::hit("code-address:{$network}", 3600) > self::PER_ADDRESS_PER_HOUR
            || RateLimiter::hit("code-phone:{$phone}", 86400) > $this->settings->get('signin.codes_per_phone')
            || RateLimiter::hit('code-shop', 86400) > $this->settings->get('signin.codes_per_day');
        if ($tooMany) {
            return __('Too many codes were sent. Please try again later, or sign in with your password.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        try {
            $this->sms->send($phone, __(':code is your :shop code. It works for :minutes minutes. Do not share it with anyone.', ['code' => $code, 'shop' => config('app.name'), 'minutes' => self::MINUTES]));
        } catch (Throwable $e) {
            report($e);
            RateLimiter::clear($wait);

            return __('The code could not be sent. Please try again, or sign in with your password.');
        }
        $id = Str::random(20);
        $request->session()->put(self::SESSION_KEY, [
            'id' => $id, 'phone' => $phone, 'hash' => $this->hash($id, $code), 'until' => now()->addMinutes(self::MINUTES)->timestamp,
        ]);

        return null;
    }

    /** The number that is waiting for its code in this browser. */
    public function waitingFor(Request $request): ?string
    {
        $sent = $request->session()->get(self::SESSION_KEY);

        return $sent && $sent['until'] > now()->timestamp ? $sent['phone'] : null;
    }

    /** The proven number, or null when the code is wrong, old or tried too often. A code works once. */
    public function check(Request $request, string $code): ?string
    {
        $phone = $this->waitingFor($request);
        if ($phone === null) {
            return null;
        }
        $sent = $request->session()->get(self::SESSION_KEY);
        if (RateLimiter::hit("code-try:{$sent['id']}", self::MINUTES * 60) > self::TRIES) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }
        if (! hash_equals($sent['hash'], $this->hash($sent['id'], $code))) {
            return null;
        }
        $request->session()->forget(self::SESSION_KEY);

        return $phone;
    }

    private function hash(string $id, string $code): string
    {
        return hash_hmac('sha256', $id.$code, config('app.key'));
    }
}
