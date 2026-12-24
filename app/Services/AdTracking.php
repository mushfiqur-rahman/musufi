<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\Service;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Support\Visitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Tells Facebook what happens in the shop, so the owner can see which ads bring
 * orders. Only for visitors who agreed. The browser script never runs on pages
 * where people type their details: those events come from the server alone.
 * See https://developers.facebook.com/documentation/ads-commerce/conversions-api.
 */
class AdTracking
{
    public const CHOICE = 'ad_choice';

    /** Marks a request whose page loads Facebook's script. SecurityHeaders reads it. */
    public const ON_PAGE = 'ad_script';

    private const API = 'https://graph.facebook.com/v27.0';

    private const SCRIPT_PAGES = ['home', 'products.*', 'category', 'cart', 'faq', 'page'];

    public function __construct(private readonly Connections $connections) {}

    public function isReady(): bool
    {
        return $this->connections->isReady(Service::Facebook);
    }

    public function shouldAsk(Request $request): bool
    {
        return $this->isReady() && $request->cookie(self::CHOICE) === null && ! $request->user()?->isStaff();
    }

    /** Staff looking around the shop would spoil the numbers. */
    public function isAllowed(Request $request): bool
    {
        return $this->isReady() && $request->cookie(self::CHOICE) === 'yes' && ! $request->user()?->isStaff();
    }

    /** @return string|null The pixel to load on this page, or null for none. */
    public function pixelFor(Request $request): ?string
    {
        if (! $request->routeIs(...self::SCRIPT_PAGES) || ! $this->isAllowed($request)) {
            return null;
        }
        $request->attributes->set(self::ON_PAGE, true);
        $this->browserIds($request);

        return $this->connections->get(Service::Facebook, 'pixel_id');
    }

    /** @return array{name: string, id: string, data: array<string, mixed>}|null The same event for the browser. Facebook counts the pair once. */
    public function report(Request $request, string $name, ProductVariant $variant, int $qty = 1): ?array
    {
        if (! $this->isAllowed($request)) {
            return null;
        }
        $data = $this->money($variant->price * $qty, [$this->line($variant->product_id, $qty, $variant->price)]);
        $id = (string) Str::uuid();
        $this->sendLater($name, $id, $this->pageOf($request), $this->person($request), $data);

        return ['name' => $name, 'id' => $id, 'data' => $data];
    }

    public function reportCheckout(Request $request, Cart $cart): void
    {
        if ($this->isAllowed($request)) {
            $lines = $cart->lines()->map(fn (CartLine $l) => $this->line($l->variant->product_id, $l->qty, $l->variant->price))->values()->all();
            // The same cart on a reloaded page gets the same number, so it counts once.
            $id = 'checkout-'.hash('sha256', $request->session()->getId().json_encode($lines));
            $this->sendLater('InitiateCheckout', $id, route('checkout'), $this->person($request), $this->money($cart->subtotal(), $lines));
        }
    }

    /** @return array{fbp: string, fbc?: string}|null What an order keeps, to report the sale later. Null without permission. */
    public function idsForOrder(Request $request): ?array
    {
        return $this->isAllowed($request) ? $this->browserIds($request) : null;
    }

    /** Reports the sale once, when the order reaches the step the owner chose. */
    public function orderMoved(Order $order): void
    {
        $journey = OrderStatus::journey();
        $step = array_search($order->status, $journey, true);
        $chosen = array_search(OrderStatus::tryFrom((string) $this->connections->get(Service::Facebook, 'sale')), $journey, true);
        if (! $this->isReady() || $order->ad_ids === null || $step === false || $step < $chosen) {
            return;
        }
        // Claimed in one step, so two clicks at the same moment do not send it twice.
        if (! Order::query()->whereKey($order->id)->whereNull('sale_reported_at')->update(['sale_reported_at' => now()])) {
            return;
        }
        $hash = fn (?string $value) => blank($value) ? null : hash('sha256', mb_strtolower(trim($value)));
        $person = array_filter([
            ...$order->ad_ids,
            'ph' => $hash('880'.substr($order->phone, 1)),
            'em' => $hash($order->email),
            'country' => $hash('bd'),
            'client_ip_address' => $order->ip,
            'client_user_agent' => $order->user_agent,
        ]);
        $lines = $order->items->map(fn (OrderItem $i) => $this->line($i->product_id, $i->qty, $i->unit_price))->values()->all();
        $this->sendLater('Purchase', "order-{$order->number}", route('checkout'), $person,
            $this->money($order->total, $lines) + ['order_id' => $order->number],
            // Tried again when the order moves to its next step.
            fn () => Order::query()->whereKey($order->id)->update(['sale_reported_at' => null]));
    }

    private function sendLater(string $name, string $id, string $url, array $person, array $data, ?callable $onFailure = null): void
    {
        $event = ['event_name' => $name, 'event_time' => now()->getTimestamp(), 'event_id' => $id, 'action_source' => 'website',
            'event_source_url' => $url, 'user_data' => $person, 'custom_data' => $data];
        $body = array_filter([
            'data' => [$event],
            'test_event_code' => $this->connections->get(Service::Facebook, 'test_code'),
            // In the body and not in the address, so it cannot end up in a log file.
            'access_token' => $this->connections->get(Service::Facebook, 'token'),
        ]);
        $pixel = $this->connections->get(Service::Facebook, 'pixel_id');

        defer(function () use ($pixel, $body, $onFailure) {
            $answer = rescue(fn () => Http::asJson()->acceptJson()->connectTimeout(4)->timeout(8)->post(self::API."/{$pixel}/events", $body), null, false);
            if ($answer?->successful()) {
                $this->connections->worked(Service::Facebook);

                return;
            }
            $this->connections->failed(Service::Facebook, $answer === null ? 'Facebook could not be reached.' : 'Facebook refused an event (code '.$answer->status().', error '.(int) $answer->json('error.code').'). Check the pixel ID and the token.');
            $onFailure && $onFailure();
        });
    }

    /** @return array<string, string> */
    private function person(Request $request): array
    {
        return array_filter([
            ...$this->browserIds($request),
            'client_ip_address' => $request->ip(),
            'client_user_agent' => Visitor::cleanAgent($request->userAgent()),
        ]);
    }

    /**
     * Facebook's two cookies: one number for this browser, and the ad that was clicked.
     * Made here when its script has not done so. Visitors can change cookies, so the form is checked.
     *
     * @return array{fbp: string, fbc?: string}
     */
    private function browserIds(Request $request): array
    {
        $read = fn (string $name) => is_string($v = $request->cookie($name)) && preg_match('/^fb\.\d\.\d{10,16}\.[\w.-]{1,480}$/', $v) ? $v : null;
        $make = function (string $name, string $value) use ($request) {
            $cookie = 'fb.1.'.now()->getTimestampMs().'.'.$value;
            Cookie::queue(Cookie::make($name, $cookie, 60 * 24 * 90, httpOnly: false));
            $request->cookies->set($name, $cookie);

            return $cookie;
        };
        $click = $request->query('fbclid');
        $click = is_string($click) && preg_match('/^[\w-]{1,480}$/', $click) ? $click : null;
        $fbc = $read('_fbc');
        if ($click !== null && ! str_ends_with((string) $fbc, '.'.$click)) {
            $fbc = $make('_fbc', $click);
        }

        return array_filter(['fbp' => $read('_fbp') ?? $make('_fbp', (string) random_int(1_000_000_000, 9_999_999_999)), 'fbc' => $fbc]);
    }

    /** Without the part after "?", which can hold what a visitor searched for. */
    private function pageOf(Request $request): string
    {
        $page = $request->isMethod('get') ? $request->url() : Str::before((string) $request->headers->get('referer'), '?');

        return str_starts_with($page, url('/')) ? $page : url('/');
    }

    private function line(?int $product, int $qty, int $price): array
    {
        return ['id' => (string) $product, 'quantity' => $qty, 'item_price' => $price];
    }

    private function money(int $value, array $lines): array
    {
        return ['currency' => 'BDT', 'value' => $value, 'content_type' => 'product', 'content_ids' => array_column($lines, 'id'), 'contents' => $lines];
    }
}
