<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Models\BlockedPhone;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\ShopSettings;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    private function checkout(ProductVariant $variant, int $qty = 1, array $changes = [], bool $near = true): TestResponse
    {
        return $this->withSession(['cart' => [$variant->id => $qty]])
            ->from('/checkout')
            ->post('/checkout', $this->addressForm($near, $changes) + ['payment_method' => 'cod']);
    }

    public function test_a_guest_can_order_with_cash_on_delivery(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 850, 'stock' => 10]);

        $this->checkout($variant, 2, ['phone' => '+880 1712-345678'])->assertRedirect('/order-received');

        $order = Order::query()->with('items')->sole();
        $this->assertSame([1700, 60, 0, 1760], [$order->subtotal, $order->delivery_fee, $order->discount, $order->total]);
        $this->assertSame(self::PHONE, $order->phone);
        $this->assertSame(8, $variant->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['variant_id' => $variant->id, 'change' => -2]);
        $this->get('/order-received')->assertOk()->assertSee($order->number);
        $this->assertEmpty(session('cart'));
    }

    public function test_delivery_far_away_costs_more_and_can_be_free(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 500]);
        $this->checkout($variant, near: false);
        $this->assertSame(620, Order::query()->sole()->total);

        app(ShopSettings::class)->save(['delivery' => ['free_over' => 1000] + config('shop.defaults.delivery')]);
        $this->checkout($variant, 2, near: false);
        $this->assertSame(1000, Order::query()->latest('id')->first()->total);
    }

    public function test_money_sent_by_the_browser_is_ignored(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 500]);

        $this->checkout($variant, 1, ['total' => 1, 'subtotal' => 1, 'delivery_fee' => 0, 'discount' => 499, 'status' => 'delivered', 'payment_status' => 'paid', 'user_id' => 99]);

        $order = Order::query()->sole();
        $this->assertSame(560, $order->total);
        $this->assertSame('new', $order->status->value);
        $this->assertSame('unpaid', $order->payment_status->value);
        $this->assertNull($order->user_id);
    }

    public function test_more_than_the_stock_cannot_be_ordered(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 2]);

        // The cart lowers the quantity to what is left.
        $this->checkout($variant, 5);
        $this->assertSame(0, $variant->refresh()->stock);

        $this->checkout($variant, 1)->assertRedirect('/cart');
        $this->assertSame(1, Order::query()->count());
    }

    public function test_a_failed_order_changes_nothing(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 5]);

        $this->checkout($variant, 1, ['coupon' => 'NOPE'])->assertSessionHasErrors('coupon');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $variant->refresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_coupon_discount_is_worked_out_and_limited_per_customer(): void
    {
        Coupon::factory()->create(['value' => 50, 'max_discount' => 100]);
        $variant = ProductVariant::factory()->create(['price' => 500]);

        $this->checkout($variant, 1, ['coupon' => 'save10']);
        $order = Order::query()->sole();
        $this->assertSame([100, 460], [$order->discount, $order->total]);
        $this->assertDatabaseHas('coupons', ['code' => 'SAVE10', 'used_count' => 1]);

        $this->checkout($variant, 1, ['coupon' => 'SAVE10'])->assertSessionHasErrors('coupon');
    }

    public function test_coupon_limits_and_types(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 500]);
        Coupon::factory()->create(['code' => 'USED', 'usage_limit' => 1])->forceFill(['used_count' => 1])->save();
        Coupon::factory()->create(['code' => 'OLD', 'ends_at' => now()->subDay()]);
        Coupon::factory()->create(['code' => 'BIG', 'min_subtotal' => 5000]);
        Coupon::factory()->create(['code' => 'HUGE', 'type' => CouponType::Fixed, 'value' => 9999]);

        foreach (['USED', 'OLD', 'BIG'] as $code) {
            $this->checkout($variant, 1, ['coupon' => $code])->assertSessionHasErrors('coupon');
        }
        $this->checkout($variant, 1, ['coupon' => 'HUGE']);
        $this->assertSame(60, Order::query()->sole()->total, 'A coupon never makes the products cheaper than free.');
    }

    public function test_the_address_must_be_a_real_one(): void
    {
        $variant = ProductVariant::factory()->create();
        $other = $this->addressForm(near: false);

        $this->checkout($variant, 1, ['upazila_id' => $other['upazila_id']])->assertSessionHasErrors('upazila_id');
        $this->checkout($variant, 1, ['phone' => '12345'])->assertSessionHasErrors('phone');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_fake_orders_are_held_back(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => null]);
        foreach (range(1, 3) as $i) {
            $this->placeOrder(variant: $variant);
        }
        $this->checkout($variant)->assertSessionHasErrors('phone');

        BlockedPhone::query()->create(['phone' => '01811111111']);
        $this->checkout($variant, 1, ['phone' => '01811111111'])->assertSessionHasErrors('phone');

        $this->checkout($variant, 1, ['phone' => '01911111111', 'website' => 'http://spam'])->assertRedirect('/');
        $this->assertSame(3, Order::query()->count());
    }

    public function test_bkash_needs_a_number_in_settings_and_a_transaction_id(): void
    {
        $variant = ProductVariant::factory()->create();
        $bkash = ['payment_method' => 'bkash', 'payment_ref' => '9AB8CD7EFG'];
        $this->checkout($variant, 1, $bkash)->assertSessionHasErrors('payment_method');

        app(ShopSettings::class)->save(['payment' => ['cod' => true, 'bkash_number' => '01700000000', 'nagad_number' => '']]);
        $this->checkout($variant, 1, ['payment_ref' => ''] + $bkash)->assertSessionHasErrors('payment_ref');
        $this->checkout($variant, 1, $bkash)->assertRedirect('/order-received');
        $this->assertSame('unpaid', Order::query()->sole()->payment_status->value, 'Staff confirm the payment.');
    }

    public function test_the_received_page_is_only_for_the_browser_that_ordered(): void
    {
        $this->placeOrder();
        $this->get('/order-received')->assertRedirect('/');
    }

    public function test_a_signed_in_customer_sees_the_order_in_their_account(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->checkout(ProductVariant::factory()->create());
        $this->get('/account/orders')->assertOk()->assertSee($user->orders()->sole()->number);
    }

    public function test_quote_shows_the_same_totals(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 500]);
        Coupon::factory()->create();
        app()->setLocale('en');
        $this->withSession(['cart' => [$variant->id => 1], 'locale' => 'en'])
            ->postJson('/checkout/quote', ['district_id' => $this->addressForm()['district_id'], 'coupon' => 'SAVE10'])
            ->assertOk()->assertJson(['total' => taka(510), 'coupon_error' => null]);
    }
}
