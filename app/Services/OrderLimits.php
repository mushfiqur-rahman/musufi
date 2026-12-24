<?php

namespace App\Services;

use App\Models\BlockedPhone;
use App\Models\Order;
use App\Support\Visitor;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Holds back fake orders on the website. The owner sets the numbers in
 * Admin > Settings. Orders that staff type in are not limited.
 */
class OrderLimits
{
    public function __construct(private readonly ShopSettings $settings) {}

    /**
     * One checkout at a time per connection. Without this, several orders sent
     * at the same moment would all be counted before any of them is saved.
     */
    public function oneAtATime(?string $ip, Closure $callback): mixed
    {
        return Cache::lock('checkout:'.(Visitor::network($ip) ?? 'unknown'), 30)->block(10, $callback);
    }

    /** @return string|null  Why this order is refused, for the activity log. The customer is not told. */
    public function reasonToRefuse(string $phone, ?string $ip): ?string
    {
        $network = Visitor::network($ip);

        return match (true) {
            BlockedPhone::has($phone) => 'blocked_phone',
            $this->reached('phone_orders', 'phone', $phone) => 'phone_limit',
            $network !== null && $this->reached('ip_orders', 'ip_network', $network) => 'ip_limit',
            default => null,
        };
    }

    /** Cancelled orders count too, or cancelling would reset the limit. */
    private function reached(string $setting, string $column, string $value): bool
    {
        $limit = $this->settings->get("fraud.{$setting}");

        return $limit !== null && Order::query()->where($column, $value)->where('source', 'web')
            ->where('created_at', '>', now()->subDay())->count() >= $limit;
    }
}
