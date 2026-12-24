<?php

namespace App\Services;

use App\Models\ProductVariant;

final readonly class CartLine
{
    public function __construct(public ProductVariant $variant, public int $qty) {}

    public function total(): int
    {
        return $this->variant->price * $this->qty;
    }
}
