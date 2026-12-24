<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\Coupons;
use App\Services\Inventory;
use App\Services\ShopSettings;
use App\Support\Geo;
use App\Support\Visitor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a list of sizes and quantities into an order. Prices, stock, delivery
 * fee and coupon are all worked out here from the database, under a lock, so
 * nothing the browser says about money is ever trusted.
 */
class PlaceOrder
{
    /** No 0/O or 1/I/L, so numbers are easy to read out on the phone. */
    private const NUMBER_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public function __construct(
        private readonly Coupons $coupons,
        private readonly Inventory $inventory,
        private readonly ShopSettings $settings,
        private readonly Geo $geo,
    ) {}

    /** @param  array<int, int>  $quantities  variant id => quantity */
    public function handle(array $quantities, OrderDetails $details): Order
    {
        return DB::transaction(function () use ($quantities, $details) {
            $variants = $this->lockVariants($quantities);
            $subtotal = (int) $variants->sum(fn (ProductVariant $v) => $v->price * $quantities[$v->id]);
            $zone = Geo::zone($details->districtId);
            $fee = $this->settings->deliveryFee($zone, $subtotal);
            // Staff who type in an order have already agreed on the delivery by phone.
            if ($details->source === 'web' && ($far = $variants->first(fn (ProductVariant $v) => ! $v->product->reach->covers($zone)))) {
                throw ValidationException::withMessages(['cart' => __(':name cannot be sent to this district. Please take it out of your cart or choose another address.', ['name' => $far->product->localName()])]);
            }
            $coupon = null;
            $discount = 0;

            if ($details->couponCode) {
                $result = $this->coupons->check($details->couponCode, $subtotal, $fee, $details->phone, $details->userId, lock: true);
                if (! $result->accepted()) {
                    throw ValidationException::withMessages(['coupon' => $result->error]);
                }
                [$coupon, $discount] = [$result->coupon, $result->discount];
                $coupon->increment('used_count');
            }

            $order = Order::query()->create([
                'number' => $this->newNumber(),
                'user_id' => $details->userId,
                'status' => OrderStatus::New,
                'source' => $details->source,
                'ip' => $details->ip,
                'ip_network' => Visitor::network($details->ip),
                'user_agent' => Visitor::cleanAgent($details->userAgent),
                'name' => $details->name,
                'phone' => $details->phone,
                'email' => $details->email,
                'district_id' => $details->districtId,
                'upazila_id' => $details->upazilaId,
                'address_line' => $details->addressLine,
                'address' => $this->geo->format($details->addressLine, $details->districtId, $details->upazilaId),
                'zone' => $zone,
                'subtotal' => $subtotal,
                'delivery_fee' => $fee,
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'discount' => $discount,
                'total' => $subtotal + $fee - $discount,
                'payment_method' => $details->paymentMethod,
                'payment_name' => $details->paymentName,
                'payment_ref' => $details->paymentRef,
                'customer_note' => $details->customerNote,
                'admin_note' => $details->adminNote,
                'ad_ids' => $details->adIds,
            ]);

            foreach ($variants as $variant) {
                $order->items()->create([
                    'product_id' => $variant->product_id,
                    'variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_label' => $variant->label,
                    'unit_price' => $variant->price,
                    'unit_cost' => $variant->cost,
                    'qty' => $quantities[$variant->id],
                ]);
                $this->inventory->adjust($variant, -$quantities[$variant->id], 'Order', $order);
            }
            $order->events()->create(['status' => OrderStatus::New]);

            return $order;
        });
    }

    /**
     * Locks the rows in id order, so two orders for the same sizes cannot deadlock.
     *
     * @param  array<int, int>  $quantities
     * @return Collection<int, ProductVariant>
     */
    private function lockVariants(array $quantities): Collection
    {
        $variants = ProductVariant::query()->whereKey(array_keys($quantities))->orderBy('id')->lockForUpdate()->get();
        $variants->load('product.category', 'product.activeVariants');

        if ($variants->isEmpty() || $variants->count() !== count($quantities)) {
            throw ValidationException::withMessages(['cart' => __('Something in your cart is no longer sold. Please check your cart.')]);
        }
        foreach ($variants as $variant) {
            if (! $variant->is_active || ! $variant->product->isVisible() || $quantities[$variant->id] < 1 || $quantities[$variant->id] > $variant->maxQty()) {
                throw ValidationException::withMessages(['cart' => __('Not enough stock for :name. Please check your cart.', ['name' => $variant->product->localName()])]);
            }
        }

        return $variants;
    }

    /** Random, so order numbers cannot be guessed and do not reveal how many orders there are. */
    private function newNumber(): string
    {
        do {
            $number = 'MU'.now()->format('ymd');
            for ($i = 0; $i < 6; $i++) {
                $number .= self::NUMBER_ALPHABET[random_int(0, strlen(self::NUMBER_ALPHABET) - 1)];
            }
        } while (Order::query()->where('number', $number)->exists());

        return $number;
    }
}
