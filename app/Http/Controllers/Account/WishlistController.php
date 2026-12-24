<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.wishlist', ['products' => $request->user()->wishlist()->forCards()->get()]);
    }

    public function toggle(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->load('category', 'activeVariants')->isVisible(), 404);
        $changes = $request->user()->wishlist()->toggle($product);

        return back()->with('success', $changes['attached'] ? __('Saved to your wishlist') : __('Removed from your wishlist'));
    }
}
