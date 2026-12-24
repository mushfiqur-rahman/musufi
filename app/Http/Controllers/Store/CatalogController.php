<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductSearch;
use App\Services\StructuredData;
use App\Support\Digits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public const SORTS = [
        'popular' => 'Default sorting',
        'newest' => 'Sort by latest',
        'oldest' => 'Sort by oldest',
        'price_low' => 'Price low to high',
        'price_high' => 'Price high to low',
        'offers' => 'Offered products',
    ];

    private const PER_PAGE = 12;

    public const PAGE_SIZES = [16, 20, 24, 36];

    public function index(Request $request): View
    {
        return $this->list($request);
    }

    public function category(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        return $this->list($request, $category);
    }

    private function list(Request $request, ?Category $category = null): View
    {
        foreach (['min', 'max'] as $field) {
            $request->merge([$field => is_string($request->input($field)) ? Digits::toLatin($request->input($field)) : null]);
        }
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'min' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'offer' => ['nullable', 'boolean'],
            'show' => ['nullable', 'string', 'in:products,combos'],
            'per_page' => ['nullable', 'integer', Rule::in(self::PAGE_SIZES)],
            'stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::SORTS))],
        ]);

        // The "Offers" link in the menu and "Offered products" in the sort list are the same thing.
        if ($filters['offer'] ?? false) {
            $filters['sort'] = 'offers';
        }
        $filters['offer'] = ($filters['sort'] ?? null) === 'offers';

        $found = Product::query()->forCards()
            ->when($category, fn ($q) => $q->whereBelongsTo($category))
            ->when($filters['q'] ?? null, fn ($q, $term) => app(ProductSearch::class)->apply($q, $term));
        $highest = ProductVariant::query()->where('is_active', true)->whereIn('product_id', (clone $found)->select('products.id'))->max('price');

        // The sizes that match what the visitor chose.
        $fits = fn ($size) => $size
            ->when($filters['min'] ?? null, fn ($v, $min) => $v->where('price', '>=', $min))
            ->when($filters['max'] ?? null, fn ($v, $max) => $v->where('price', '<=', $max))
            ->when($filters['offer'], fn ($v) => $v->whereColumn('compare_at', '>', 'price'))
            ->when($filters['stock'] ?? null, fn ($v) => $v->where(fn ($s) => $s->whereNull('stock')->orWhere('stock', '>', 0)));

        $products = $found
            ->when($filters['show'] ?? null, fn ($q, $show) => $q->where('is_combo', $show === 'combos'))
            ->whereHas('activeVariants', $fits)
            // The card shows a size that fits, so nobody asks for "up to 500" and sees 850.
            ->with(['activeVariants' => $fits])
            ->tap(fn ($q) => $this->sort($q, $filters['sort'] ?? 'popular', $fits))
            ->paginate((int) ($filters['per_page'] ?? self::PER_PAGE))->withQueryString();

        return view('store.catalog', compact('products', 'category', 'filters') + [
            'categories' => Category::query()->active()->get(),
            'sorts' => self::SORTS,
            'pageSizes' => self::PAGE_SIZES,
            // The right end of the price slider, rounded up so the dearest product is always inside.
            'highest' => (int) ceil($highest / 50) * 50,
            'data' => app(StructuredData::class),
        ]);
    }

    private function sort(Builder $query, string $sort, callable $fits): void
    {
        // The price on the card, which is the price of its main size.
        $shown = ProductVariant::query()->select('price')->whereColumn('product_id', 'products.id')->where('is_active', true)
            ->tap($fits)->orderByDesc('is_default')->orderBy('sort')->orderBy('id')->limit(1);

        match ($sort) {
            'price_low' => $query->orderBy($shown),
            'price_high' => $query->orderByDesc($shown),
            'newest' => $query->latest(),
            'oldest' => $query->oldest(),
            default => $query->bestSelling(),
        };
        $query->orderBy('id');
    }
}
