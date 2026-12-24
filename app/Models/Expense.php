<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = ['spent_on', 'category', 'amount', 'note'];

    protected function casts(): array
    {
        return ['spent_on' => 'date', 'amount' => 'integer'];
    }

    /** Who wrote it down. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOnDay(Builder $query, CarbonInterface $day): void
    {
        $query->between($day, $day);
    }

    /** Both days are included. */
    public function scopeBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereDate('spent_on', '>=', $from->toDateString())->whereDate('spent_on', '<=', $to->toDateString());
    }
}
