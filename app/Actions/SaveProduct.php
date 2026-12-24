<?php

namespace App\Actions;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Inventory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Saves a product together with its sizes and new photos. */
class SaveProduct
{
    public function __construct(private readonly Inventory $inventory, private readonly AddProductPhotos $photos) {}

    /** @param  array<string, mixed>  $data  Validated by ProductRequest. */
    public function handle(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $product->fill(Arr::except($data, ['variants', 'default_variant', 'images']))->save();

            $kept = [];
            foreach (array_values($data['variants']) as $i => $row) {
                $variant = isset($row['id'])
                    ? $product->variants()->findOrFail($row['id'])
                    : $product->variants()->make();
                $isNew = ! $variant->exists;
                $variant->fill(Arr::except($row, ['id', 'stock']) + ['sort' => $i, 'is_default' => $i === (int) ($data['default_variant'] ?? 0)]);
                $variant->low_stock ??= 5;
                $variant->save();
                // Existing stock is changed on the Stock page. This form may have been
                // open while orders came in, and would overwrite the newer number.
                if ($isNew && isset($row['stock'])) {
                    $this->inventory->set($variant, (int) $row['stock'], 'Opening stock');
                }
                $kept[] = $variant->id;
            }
            // Old orders keep their own copy of the name and price.
            $product->variants()->whereNotIn('id', $kept)->get()->each(fn (ProductVariant $v) => $v->delete());

            $this->photos->handle($product, $data['images'] ?? []);

            return $product;
        });
    }
}
