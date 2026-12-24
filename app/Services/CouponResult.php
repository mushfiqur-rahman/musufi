<?php

namespace App\Services;

use App\Models\Coupon;

final readonly class CouponResult
{
    private function __construct(public ?Coupon $coupon, public int $discount, public ?string $error) {}

    public static function accept(Coupon $coupon, int $discount): self
    {
        return new self($coupon, $discount, null);
    }

    public static function refuse(string $error): self
    {
        return new self(null, 0, $error);
    }

    public function accepted(): bool
    {
        return $this->coupon !== null;
    }
}
