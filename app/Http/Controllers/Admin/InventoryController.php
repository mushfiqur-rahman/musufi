<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\Inventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.inventory', [
            'variants' => ProductVariant::query()->with('product')
                ->when($request->boolean('low'), fn ($q) => $q->whereNotNull('stock')->whereColumn('stock', '<=', 'low_stock'))
                ->orderBy('product_id')->orderBy('sort')->paginate(40)->withQueryString(),
            'movements' => StockMovement::query()->with(['variant.product', 'user'])->latest('id')->limit(15)->get(),
        ]);
    }

    public function update(Request $request, ProductVariant $variant, Inventory $inventory): RedirectResponse
    {
        $data = $request->validate([
            'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'low_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);
        $before = $variant->stock;
        $variant->update(['low_stock' => $data['low_stock']]);
        $inventory->set($variant, isset($data['stock']) ? (int) $data['stock'] : null);
        ActivityLog::record('stock.update', "{$variant->product->name}, {$variant->label}", ['from' => $before, 'to' => $data['stock'] ?? null]);

        return back()->with('success', 'Stock saved.');
    }
}
