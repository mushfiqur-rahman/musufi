<?php

namespace Tests;

use App\Actions\OrderDetails;
use App\Actions\PlaceOrder;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected const PHONE = '01712345678';

    /** The tests have an English shop with charges of their own, so the starting values in config/shop.php can change freely. */
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'shop.locales' => ['en' => 'English'],
            'shop.defaults.contact.phone' => '01700000000',
            'shop.defaults.delivery' => [
                'local_fee' => 60, 'local_days' => '1 day', 'division_fee' => 90, 'division_days' => '2 days',
                'country_fee' => 120, 'country_days' => '3 days', 'free_over' => null,
            ],
        ]);
    }

    /** @return array<string, mixed> A valid address form, in the shop's own district or in Dhaka. */
    protected function addressForm(bool $near = true, array $changes = []): array
    {
        $geo = app(Geo::class);
        $district = $geo->districts()->search($near ? 'Jashore' : 'Dhaka');

        return $changes + [
            'name' => 'Rahim Uddin',
            'phone' => self::PHONE,
            'district_id' => $district,
            'upazila_id' => $geo->upazilas((int) $district)->keys()->first(),
            'line' => 'House 4, Road 7',
        ];
    }

    protected function placeOrder(?User $user = null, int $qty = 1, ?ProductVariant $variant = null, string $phone = self::PHONE, ?string $ip = null): Order
    {
        $variant ??= ProductVariant::factory()->create();
        $form = $this->addressForm();

        return app(PlaceOrder::class)->handle([$variant->id => $qty], new OrderDetails(
            name: $form['name'], phone: $phone, districtId: (int) $form['district_id'],
            upazilaId: (int) $form['upazila_id'], addressLine: $form['line'], userId: $user?->id, ip: $ip,
        ))->refresh();
    }
}
