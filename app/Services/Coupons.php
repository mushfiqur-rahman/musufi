<?php

namespace App\Services;

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;

/** The single set of coupon rules, used for the checkout preview and again when the order is placed. */
class Coupons
{
    /** @param  bool  $lock  Pass true inside the order transaction, so a limited coupon cannot be used twice at once. */
    public function check(string $code, int $subtotal, int $deliveryFee, ?string $phone, ?int $userId, bool $lock = false): CouponResult
    {
        $coupon = Coupon::query()->where('code', mb_strtoupper(trim($code)))->when($lock, fn ($q) => $q->lockForUpdate())->first();

        if ($coupon === null || ! $coupon->is_active || $coupon->starts_at?->isFuture()) {
            return CouponResult::refuse(__('This coupon code is not valid.'));
        }
        if ($coupon->ends_at?->isPast()) {
            return CouponResult::refuse(__('This coupon has expired.'));
        }
        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return CouponResult::refuse(__('This coupon has been used up.'));
        }
        if ($subtotal < $coupon->min_subtotal) {
            return CouponResult::refuse(__('Order at least :amount to use this coupon.', ['amount' => taka($coupon->min_subtotal)]));
        }
        if ($this->timesUsed($coupon, $phone, $userId) >= $coupon->per_customer) {
            return CouponResult::refuse(__('You have already used this coupon.'));
        }

        return CouponResult::accept($coupon, $this->discount($coupon, $subtotal, $deliveryFee));
    }

    private function discount(Coupon $coupon, int $subtotal, int $deliveryFee): int
    {
        return match ($coupon->type) {
            CouponType::Percent => min(intdiv($subtotal * $coupon->value, 100), $coupon->max_discount ?? PHP_INT_MAX),
            CouponType::Fixed => min($coupon->value, $subtotal),
            CouponType::FreeDelivery => $deliveryFee,
        };
    }

    private function timesUsed(Coupon $coupon, ?string $phone, ?int $userId): int
    {
        if ($phone === null && $userId === null) {
            return 0;
        }

        return Order::query()
            ->where('coupon_id', $coupon->id)
            ->where('status', '!=', OrderStatus::Cancelled)
            ->where(fn ($q) => $q
                ->when($phone, fn ($q) => $q->orWhere('phone', $phone))
                ->when($userId, fn ($q) => $q->orWhere('user_id', $userId)))
            ->count();
    }
}
