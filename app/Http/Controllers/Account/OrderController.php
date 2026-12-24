<?php

namespace App\Http\Controllers\Account;

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\ReturnReason;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\Cart;
use App\Services\ShopSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.orders.index', [
            'orders' => $request->user()->orders()->with('items')->latest()->paginate(10),
        ]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        return view('account.orders.show', [
            'order' => $order->load(['items.product', 'events', 'returnRequest']),
            'reasons' => ReturnReason::cases(),
        ]);
    }

    public function invoice(Order $order, ShopSettings $settings): View
    {
        Gate::authorize('view', $order);

        return view('invoice', ['orders' => collect([$order->load('items')]), 'settings' => $settings]);
    }

    public function cancel(Order $order, ChangeOrderStatus $change): RedirectResponse
    {
        Gate::authorize('cancel', $order);
        $change->handle($order, OrderStatus::Cancelled, __('Cancelled by the customer'));
        ActivityLog::record('order.cancel', $order->number);

        return back()->with('success', __('Your order is cancelled.'));
    }

    public function reorder(Order $order, Cart $cart): RedirectResponse
    {
        Gate::authorize('view', $order);
        $order->load('items.variant.product.category', 'items.variant.product.activeVariants');
        $added = 0;
        foreach ($order->items as $item) {
            if ($item->variant?->is_active && $item->variant->product->isVisible() && $cart->add($item->variant, $item->qty)) {
                $added++;
            }
        }

        return $added
            ? redirect()->route('cart')->with('success', __('The items are in your cart at today\'s prices.'))
            : back()->with('error', __('None of these items can be ordered right now.'));
    }
}
