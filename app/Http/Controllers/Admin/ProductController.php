<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SaveProduct;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Services\ImageStore;
use App\Services\ProductSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
        ]);

        return view('admin.products.index', [
            'products' => Product::query()->with(['category', 'variants', 'images'])
                ->when($filters['q'] ?? null, fn ($q, $v) => app(ProductSearch::class)->apply($q, $v))
                ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
                ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
                ->orderBy('sort')->orderBy('id')->paginate(25)->withQueryString(),
            'categories' => Category::query()->orderBy('sort')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product(['status' => ProductStatus::Draft, 'is_featured' => false, 'sort' => 0]));
    }

    public function store(ProductRequest $request, SaveProduct $save): RedirectResponse
    {
        $product = $save->handle(new Product, $request->validated());
        ActivityLog::record('product.create', $product->name);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product created.');
    }

    public function edit(Product $product): View
    {
        return $this->form($product->load(['variants', 'images']));
    }

    public function update(ProductRequest $request, Product $product, SaveProduct $save): RedirectResponse
    {
        $prices = fn () => $product->variants()->pluck('price', 'label')->all();
        $before = $prices();
        $save->handle($product, $request->validated());
        $after = $prices();
        ActivityLog::record('product.update', $product->name, $before === $after ? [] : ['old_prices' => $before, 'new_prices' => $after]);
        if ($request->hasFile('images')) {
            ActivityLog::record('product.images', $product->name);
        }

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product saved.');
    }

    public function destroy(Product $product, ImageStore $images): RedirectResponse
    {
        $paths = $product->images()->pluck('path');
        $product->delete();
        $paths->each(fn (string $path) => $images->delete($path));
        ActivityLog::record('product.delete', $product->name);

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    private function form(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('sort')->get(),
            'statuses' => ProductStatus::cases(),
        ]);
    }
}
