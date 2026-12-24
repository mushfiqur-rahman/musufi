<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Services\AdTracking;
use App\Services\Cart;
use App\Services\ShopSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Answers with JSON when the page's script asks, and with a redirect when scripts are off. */
class CartController extends Controller
{
    public function __construct(private readonly Cart $cart, private readonly ShopSettings $settings) {}

    public function index(): View
    {
        return view('store.cart', ['cart' => $this->cart, 'settings' => $this->settings]);
    }

    public function drawer(): JsonResponse
    {
        return $this->state();
    }

    public function store(Request $request, AdTracking $ads): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'qty' => ['sometimes', 'integer', 'min:1', 'max:'.ProductVariant::MAX_QTY],
            'buy_now' => ['sometimes', 'boolean'],
        ]);
        $variant = ProductVariant::query()->with('product.category', 'product.activeVariants')->find($data['variant_id']);
        abort_unless($variant?->is_active && $variant->product->isVisible(), 404);

        $added = $this->cart->add($variant, (int) ($data['qty'] ?? 1));
        $ad = $added ? $ads->report($request, 'AddToCart', $variant, (int) ($data['qty'] ?? 1)) : null;
        if ($request->boolean('buy_now') && ! $this->cart->isEmpty()) {
            return redirect()->route('checkout');
        }
        $message = $added ? __('Added to cart') : __('No more of this size is in stock.');

        return $request->expectsJson()
            ? $this->state($message, $added ? 200 : 422, $ad)
            : back()->with($added ? 'success' : 'error', $message);
    }

    public function update(Request $request, ProductVariant $variant): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:0', 'max:'.ProductVariant::MAX_QTY]]);
        $this->cart->update($variant, (int) $data['qty']);

        return $request->expectsJson() ? $this->state() : back();
    }

    public function destroy(Request $request, int $variant): JsonResponse|RedirectResponse
    {
        $this->cart->remove($variant);

        return $request->expectsJson() ? $this->state() : back();
    }

    private function state(?string $message = null, int $status = 200, ?array $ad = null): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'count' => num($this->cart->count()),
            'subtotal' => taka($this->cart->subtotal()),
            'html' => view('store.partials.cart-lines', ['cart' => $this->cart])->render(),
            'ad' => $ad,
        ], $status);
    }
}
