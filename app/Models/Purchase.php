<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Goods bought to sell again. Write one only through App\Actions\RecordPurchase, which also moves the stock. */
class Purchase extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['bought_on' => 'date', 'qty' => 'integer', 'unit_cost' => 'integer', 'extra_cost' => 'integer'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /** Both days are included. */
    public function scopeBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereDate('bought_on', '>=', $from->toDateString())->whereDate('bought_on', '<=', $to->toDateString());
    }

    public function total(): int
    {
        return $this->qty * $this->unit_cost + $this->extra_cost;
    }

    /** What one piece really cost, with its share of transport and packing. */
    public function costEach(): int
    {
        return (int) round($this->total() / max(1, $this->qty));
    }
}
