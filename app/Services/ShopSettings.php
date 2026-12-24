<?php

namespace App\Services;

use App\Enums\DeliveryZone;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use PDOException;

/**
 * Settings the owner edits in Admin > Settings. Defaults live in config/shop.php
 * and anything saved in the database is laid over them.
 */
class ShopSettings
{
    private const CACHE_KEY = 'shop.settings';

    private ?array $values = null;

    public function get(string $key): mixed
    {
        return data_get($this->all(), $key);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->values ??= self::lay(
            config('shop.defaults'),
            $this->saved(),
        );
    }

    /**
     * What the owner saved. Without a database the defaults are used, so that the
     * error page can still show the shop's name.
     *
     * @return array<string, mixed>
     */
    private function saved(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());
        } catch (PDOException) {
            return [];
        }
    }

    /**
     * Saved values over the defaults. A list, such as the menu, is replaced as a
     * whole: otherwise a removed line would come back from the defaults.
     *
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $saved
     * @return array<string, mixed>
     */
    private static function lay(array $defaults, array $saved): array
    {
        foreach ($saved as $key => $value) {
            $old = $defaults[$key] ?? null;
            $defaults[$key] = is_array($value) && is_array($old) && ! array_is_list($old) ? self::lay($old, $value) : $value;
        }

        return $defaults;
    }

    /** @param  array<string, array<string, mixed>>  $groups */
    public function save(array $groups): void
    {
        foreach ($groups as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget(self::CACHE_KEY);
        $this->values = null;
    }

    public function deliveryFee(DeliveryZone $zone, int $subtotal): int
    {
        $free = $this->get('delivery.free_over');

        return $free !== null && $subtotal >= $free ? 0 : (int) $this->get("delivery.{$zone->value}_fee");
    }

    /** For people and for tel: links. Null until the owner fills it in. */
    public function phone(): ?string
    {
        return $this->get('contact.phone') ?: null;
    }

    public function logoUrl(): string
    {
        return $this->picture('logo') ?? asset('logo.png');
    }

    /** The picture that Facebook and WhatsApp show with a link to the shop. */
    public function shareUrl(): string
    {
        return $this->picture('share') ?? asset('share.png');
    }

    public function picture(string $name): ?string
    {
        $path = $this->get("brand.{$name}");

        return $path ? url(Storage::disk('public')->url($path)) : null;
    }

    public function title(): string
    {
        return $this->get('brand.title') ?: __('Sweets, bakery, homemade and natural food from Jashore');
    }

    public function description(): string
    {
        return $this->get('brand.description') ?: __('Jashore sweets, bakery, homemade and natural food. Order online and pay when you receive it.');
    }

    public function whatsappUrl(?string $text = null): string
    {
        $number = preg_replace('/\D/', '', (string) $this->get('contact.whatsapp'));

        return "https://wa.me/{$number}".($text ? '?text='.rawurlencode($text) : '');
    }
}
