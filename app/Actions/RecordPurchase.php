<?php

namespace App\Actions;

use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Services\Inventory;
use Illuminate\Support\Facades\DB;

/**
 * Writes down goods bought to sell again. The pieces go into the stock, and the
 * size's cost becomes the average over what was on the shelf and what came in,
 * so the profit report stays right when the buying price changes.
 */
class RecordPurchase
{
    public function __construct(private readonly Inventory $inventory) {}

    /** @param  array{bought_on: string, supplier_id?: ?int, variant_id: int, qty: int, unit_cost: int, extra_cost?: ?int, note?: ?string}  $data */
    public function handle(array $data, ?int $userId): Purchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $variant = ProductVariant::query()->with('product')->lockForUpdate()->findOrFail($data['variant_id']);
            $purchase = Purchase::query()->create([
                ...$data,
                'extra_cost' => $data['extra_cost'] ?? 0,
                'item' => $variant->product->name.', '.$variant->label,
                'user_id' => $userId,
            ]);

            $onShelf = $variant->cost === null ? 0 : max(0, (int) $variant->stock);
            $variant->update(['cost' => (int) round(($onShelf * (int) $variant->cost + $purchase->total()) / ($onShelf + $purchase->qty))]);
            $this->inventory->adjust($variant, $purchase->qty, 'Purchase');

            return $purchase;
        });
    }

    /** Takes the pieces out of the stock again. The average cost stays: change it on the product when it is wrong. */
    public function undo(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $variant = ProductVariant::query()->lockForUpdate()->find($purchase->variant_id);
            if ($variant) {
                $this->inventory->adjust($variant, -min($purchase->qty, max(0, (int) $variant->stock)), 'Purchase deleted');
            }
            $purchase->delete();
        });
    }
}
