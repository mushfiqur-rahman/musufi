<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** The only place stock changes, so every change is also written to the stock history. */
class Inventory
{
    /** Changes stock by an amount. Sizes without stock tracking are left alone. */
    public function adjust(ProductVariant $variant, int $change, string $reason, ?Order $order = null): void
    {
        if ($variant->stock === null || $change === 0) {
            return;
        }
        $variant->forceFill(['stock' => $variant->stock + $change])->save();
        $this->log($variant, $change, $reason, $order);
    }

    /** Sets the counted amount. Null turns stock tracking off. */
    public function set(ProductVariant $variant, ?int $stock, string $reason = 'Counted'): void
    {
        DB::transaction(function () use ($variant, $stock, $reason) {
            $current = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            if ($current->stock === $stock) {
                return;
            }
            $change = ($stock ?? 0) - ($current->stock ?? 0);
            $current->forceFill(['stock' => $stock])->save();
            $this->log($current, $change, $stock === null ? 'Tracking turned off' : $reason);
        });
    }

    /** Puts an order's items back on the shelf. Call inside a transaction. */
    public function restock(Order $order, string $reason): void
    {
        $quantities = $order->items->whereNotNull('variant_id')->groupBy('variant_id')->map->sum('qty');
        $variants = ProductVariant::query()->whereKey($quantities->keys())->orderBy('id')->lockForUpdate()->get();
        foreach ($variants as $variant) {
            $this->adjust($variant, $quantities[$variant->id], $reason, $order);
        }
    }

    private function log(ProductVariant $variant, int $change, string $reason, ?Order $order = null): void
    {
        StockMovement::query()->create([
            'variant_id' => $variant->id,
            'order_id' => $order?->id,
            'user_id' => Auth::id(),
            'change' => $change,
            'reason' => $reason,
        ]);
    }
}
