<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RecordPurchase;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Reports;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Goods bought to sell again. */
class PurchaseController extends Controller
{
    public function index(Request $request, Reports $reports): View
    {
        $filters = $request->validate(['supplier' => ['nullable', 'integer']]);

        return view('admin.purchases', [
            'purchases' => Purchase::query()->with(['supplier', 'variant.product'])
                ->when($filters['supplier'] ?? null, fn ($q, $id) => $q->where('supplier_id', $id))
                ->latest('bought_on')->latest('id')->paginate(30)->withQueryString(),
            'suppliers' => Supplier::query()->withCount('purchases')->orderBy('name')->get(),
            // Products marked as resale first, because those are what is bought most.
            'sizes' => ProductVariant::query()->with('product')->get()
                ->sortBy(fn (ProductVariant $v) => [! $v->product->is_resale, $v->product->name, $v->sort])
                ->mapWithKeys(fn (ProductVariant $v) => [$v->id => "{$v->product->name}, {$v->label}"]),
            'month' => $reports->purchases(now()->startOfMonth(), now()),
            'chosen' => $filters['supplier'] ?? null,
        ]);
    }

    public function store(Request $request, RecordPurchase $record): RedirectResponse
    {
        $data = $request->validate([
            'bought_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_cost' => ['required', 'integer', 'min:0', 'max:1000000'],
            'extra_cost' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:200'],
        ], attributes: ['variant_id' => 'product', 'qty' => 'pieces', 'unit_cost' => 'price for one']);
        $purchase = $record->handle($data, $request->user()->id);
        ActivityLog::record('purchase.create', $purchase->item, ['pieces' => $purchase->qty, 'total' => $purchase->total()]);

        return redirect()->route('admin.purchases.index')->with('success', 'Purchase saved. One piece costs you '.taka($purchase->costEach()).', and the average cost of this size is now '.taka($purchase->variant->cost).'.');
    }

    public function destroy(Purchase $purchase, RecordPurchase $record): RedirectResponse
    {
        $record->undo($purchase);
        ActivityLog::record('purchase.delete', $purchase->item, ['pieces' => $purchase->qty, 'total' => $purchase->total()]);

        return back()->with('success', 'Purchase deleted and its pieces taken out of the stock.');
    }
}
