<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Services\AdTracking;
use App\Services\Inventory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Moves an order to its next step and does what that step implies for stock and coupons. */
class ChangeOrderStatus
{
    public function __construct(private readonly Inventory $inventory, private readonly AdTracking $ads) {}

    /** @param  bool  $restock  For returns: whether the goods can be sold again. Cancelled orders are always restocked. */
    public function handle(Order $order, OrderStatus $to, ?string $note = null, bool $restock = false): Order
    {
        $order = DB::transaction(function () use ($order, $to, $note, $restock) {
            $order = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->canBecome($to)) {
                throw ValidationException::withMessages([
                    'status' => __('This order can no longer be changed to ":status".', ['status' => $to->label()]),
                ]);
            }

            if ($to === OrderStatus::Cancelled) {
                $this->inventory->restock($order, 'Order cancelled');
                Coupon::query()->whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
            } elseif ($to === OrderStatus::Returned && $restock) {
                $this->inventory->restock($order, 'Order returned');
            }

            $order->status = $to;
            if ($to === OrderStatus::Delivered) {
                $order->delivered_at = now();
            }
            $order->save();
            $order->events()->create(['status' => $to, 'note' => $note, 'user_id' => Auth::id()]);

            return $order;
        });
        $this->ads->orderMoved($order);

        return $order;
    }
}
