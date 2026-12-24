<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * The visitor's cart. The session only holds size ids and quantities; prices and
 * stock are read from the database every time.
 */
class Cart
{
    private const KEY = 'cart';

    private const MAX_LINES = 30;

    /** @var Collection<int, CartLine>|null */
    private ?Collection $lines = null;

    public function __construct(private readonly Session $session) {}

    /** @return Collection<int, CartLine> */
    public function lines(): Collection
    {
        if ($this->lines !== null) {
            return $this->lines;
        }
        $wanted = $this->stored();
        if ($wanted === []) {
            return $this->lines = collect();
        }

        return $this->lines = ProductVariant::query()
            ->with(['product.images', 'product.category', 'product.activeVariants'])
            ->whereKey(array_keys($wanted))
            ->get()
            ->filter(fn (ProductVariant $v) => $v->is_active && $v->product->isVisible() && $v->inStock())
            ->sortBy(fn (ProductVariant $v) => array_search($v->id, array_keys($wanted), true))
            ->map(fn (ProductVariant $v) => new CartLine($v, min($wanted[$v->id], $v->maxQty())))
            ->values();
    }

    /** Adds to what is already there, never past the stock. Returns false when nothing could be added. */
    public function add(ProductVariant $variant, int $qty): bool
    {
        $items = $this->stored();
        $before = $items[$variant->id] ?? 0;
        $after = min($before + $qty, $variant->maxQty());
        if ($after <= $before || (! isset($items[$variant->id]) && count($items) >= self::MAX_LINES)) {
            return false;
        }
        $items[$variant->id] = $after;
        $this->store($items);

        return true;
    }

    public function update(ProductVariant $variant, int $qty): void
    {
        $items = $this->stored();
        if (! isset($items[$variant->id])) {
            return;
        }
        $items[$variant->id] = min($qty, $variant->maxQty());
        $this->store(array_filter($items, fn (int $q) => $q > 0));
    }

    public function remove(int $variantId): void
    {
        $items = $this->stored();
        unset($items[$variantId]);
        $this->store($items);
    }

    public function clear(): void
    {
        $this->store([]);
    }

    public function isEmpty(): bool
    {
        return $this->lines()->isEmpty();
    }

    public function count(): int
    {
        return (int) $this->lines()->sum('qty');
    }

    public function subtotal(): int
    {
        return (int) $this->lines()->sum(fn (CartLine $l) => $l->total());
    }

    /** @return array<int, int> variant id => quantity */
    private function stored(): array
    {
        return $this->session->get(self::KEY, []);
    }

    /** @param  array<int, int>  $items */
    private function store(array $items): void
    {
        $this->session->put(self::KEY, $items);
        $this->lines = null;
    }
}
