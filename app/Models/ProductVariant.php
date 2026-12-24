<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasFactory;

    /** The most of one size a customer can put in one order. */
    public const MAX_QTY = 20;

    /** Stock is left out on purpose: change it through App\Services\Inventory. */
    protected $fillable = ['label', 'label_bn', 'price', 'compare_at', 'cost', 'sku', 'low_stock', 'is_default', 'is_active', 'sort'];

    protected function casts(): array
    {
        return [
            'price' => 'integer', 'compare_at' => 'integer', 'cost' => 'integer', 'stock' => 'integer',
            'low_stock' => 'integer', 'is_default' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'variant_id');
    }

    public function localLabel(): string
    {
        return app()->getLocale() === 'bn' && filled($this->label_bn) ? $this->label_bn : $this->label;
    }

    public function maxQty(): int
    {
        return $this->stock === null ? self::MAX_QTY : max(0, min(self::MAX_QTY, $this->stock));
    }

    public function inStock(): bool
    {
        return $this->maxQty() > 0;
    }

    public function isLow(): bool
    {
        return $this->stock !== null && $this->stock <= $this->low_stock;
    }

    /** Taka saved against the old price, or 0. */
    public function amountOff(): int
    {
        return max(0, ($this->compare_at ?? 0) - $this->price);
    }
}
