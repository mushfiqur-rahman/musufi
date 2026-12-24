<?php

namespace App\Support;

use App\Enums\DeliveryZone;
use App\Services\ShopSettings;
use Illuminate\Support\Collection;

/**
 * Districts and upazilas/thanas of Bangladesh, from resources/data/bd-geo.
 * Used for the address form and to check again what the browser sent.
 */
class Geo
{
    /** @var array<int, string> id => name */
    private array $districts = [];

    /** @var array<int, int> district => division */
    private array $divisionOf = [];

    /** @var array<int, string> id => name */
    private array $divisions = [];

    /** @var array<int, array{district: int, name: string}> */
    private array $upazilas = [];

    public function __construct(?string $locale = null)
    {
        $english = ($locale ?? app()->getLocale()) === 'en';
        $raw = json_decode(file_get_contents(resource_path('data/bd-geo/areas.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($raw['divisions'] as [$id, $bn, $en]) {
            $this->divisions[$id] = $english ? $en : $bn;
        }
        foreach ($raw['districts'] as [$id, $division, $bn, $en]) {
            $this->districts[$id] = $english ? $en : $bn;
            $this->divisionOf[$id] = $division;
        }
        // Dhaka city thanas come first, because most Dhaka orders come from them.
        foreach ([...$raw['cityThanas'], ...$raw['upazilas']] as [$id, $district, $bn, $en]) {
            $this->upazilas[$id] = ['district' => $district, 'name' => $english ? $en : $bn];
        }
    }

    /** @return Collection<int, string> */
    public function districts(): Collection
    {
        return collect($this->districts)->sort();
    }

    /** @return Collection<int, string> */
    public function upazilas(int $district): Collection
    {
        return collect($this->upazilas)->where('district', $district)->map(fn (array $u) => $u['name']);
    }

    public function isValid(int $district, int $upazila): bool
    {
        return isset($this->districts[$district]) && ($this->upazilas[$upazila]['district'] ?? null) === $district;
    }

    public function format(string $line, int $district, int $upazila): string
    {
        return implode(', ', array_filter([
            $line, $this->upazilas[$upazila]['name'] ?? null, $this->districts[$district] ?? null,
        ]));
    }

    public function districtName(int $district): string
    {
        return $this->districts[$district] ?? '';
    }

    public function divisionName(int $district): string
    {
        return $this->divisions[$this->divisionOf[$district] ?? 0] ?? '';
    }

    /** How far a district is from the shop's own district, which the owner sets in Admin > Settings. */
    public static function zone(int $district): DeliveryZone
    {
        $home = (int) app(ShopSettings::class)->get('contact.district_id');
        $geo = app(self::class);

        return match (true) {
            $district === $home => DeliveryZone::Local,
            isset($geo->divisionOf[$district]) && $geo->divisionOf[$district] === ($geo->divisionOf[$home] ?? null) => DeliveryZone::Division,
            default => DeliveryZone::Country,
        };
    }
}
