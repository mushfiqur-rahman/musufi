<?php

namespace App\Mcp;

use App\Models\Product;
use App\Models\ProductVariant;

/** What a tool tells about a product. Only what the shop's pages show too, so not how many are left. */
class ProductFacts
{
    /** @return array<string, mixed> */
    public static function of(Product $product): array
    {
        return [
            'slug' => $product->slug,
            'name' => $product->name,
            'summary' => $product->summary ?: $product->short,
            'url' => route('products.show', $product),
            'sizes' => $product->activeVariants->map(fn (ProductVariant $v) => [
                'size_id' => $v->id,
                'label' => $v->label,
                'price' => $v->price,
                'old_price' => $v->amountOff() ? $v->compare_at : null,
                'currency' => 'BDT',
                'in_stock' => $v->inStock(),
            ])->values()->all(),
        ];
    }
}
