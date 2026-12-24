<?php

namespace App\Enums;

use App\Services\ShopSettings;
use App\Support\Geo;

/**
 * Where an order goes, seen from the shop's own district (Admin > Settings).
 * The cases run from near to far. A product's "reach" is the farthest zone it
 * can travel to: fresh sweets stay near, honey goes everywhere.
 */
enum DeliveryZone: string
{
    case Local = 'local';
    case Division = 'division';
    case Country = 'country';

    public function label(): string
    {
        $home = (int) app(ShopSettings::class)->get('contact.district_id');
        $geo = app(Geo::class);

        return match ($this) {
            self::Local => __('Inside :district', ['district' => $geo->districtName($home)]),
            self::Division => __('Rest of :division division', ['division' => $geo->divisionName($home)]),
            self::Country => __('Rest of Bangladesh'),
        };
    }

    /** What the product page says about a product that goes no farther than this. */
    public function reachText(): string
    {
        $home = (int) app(ShopSettings::class)->get('contact.district_id');
        $geo = app(Geo::class);

        return match ($this) {
            self::Local => __('Delivered only inside :district, to keep it fresh', ['district' => $geo->districtName($home)]),
            self::Division => __('Delivered only in :division division, to keep it fresh', ['division' => $geo->divisionName($home)]),
            self::Country => __('Delivered all over Bangladesh'),
        };
    }

    public function covers(self $zone): bool
    {
        return array_search($this, self::cases(), true) >= array_search($zone, self::cases(), true);
    }
}
