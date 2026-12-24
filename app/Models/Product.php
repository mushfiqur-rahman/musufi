<?php

namespace App\Models;

use App\Enums\DeliveryZone;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\Concerns\HasLocalName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, HasLocalName;

    protected $fillable = [
        'category_id', 'slug', 'name', 'name_bn', 'search_words', 'short', 'badge', 'summary', 'origin', 'facts', 'sections',
        'faq', 'art', 'status', 'is_featured', 'is_combo', 'is_resale', 'reach', 'meta_title', 'meta_description', 'sort',
    ];

    /** Set here too, so a new product has them before it is read back from the database. */
    protected $attributes = ['is_resale' => false, 'reach' => 'country'];

    protected function casts(): array
    {
        return [
            'facts' => 'array',
            'sections' => 'array',
            'faq' => 'array',
            'status' => ProductStatus::class,
            'is_featured' => 'boolean',
            'is_combo' => 'boolean',
            'is_resale' => 'boolean',
            'reach' => DeliveryZone::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort')->orderBy('id');
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->approved()->latest();
    }

    /** Products a visitor may see and buy. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ProductStatus::Published)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->whereHas('activeVariants');
    }

    /** Loads what a product card needs, so lists never run a query per card. */
    public function scopeForCards(Builder $query): void
    {
        $query->visible()->with(['activeVariants', 'images']);
    }

    public function scopeBestSelling(Builder $query): void
    {
        $query->withSum(['orderItems as sold' => fn ($q) => $q->whereHas(
            'order', fn ($o) => $o->whereNotIn('status', OrderStatus::lost()),
        )], 'qty')->orderByDesc('sold')->orderBy('sort');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isVisible(): bool
    {
        return $this->status === ProductStatus::Published
            && $this->category->is_active
            && $this->activeVariants->isNotEmpty();
    }

    /** The size selected first: the default one, or the first that can be bought. */
    public function mainVariant(): ?ProductVariant
    {
        $variants = $this->activeVariants;
        $default = $variants->firstWhere('is_default', true) ?? $variants->first();

        return $default?->inStock() ? $default : ($variants->first(fn ($v) => $v->inStock()) ?? $default);
    }
}
