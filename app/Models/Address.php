<?php

namespace App\Models;

use App\Support\Geo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = ['label', 'name', 'phone', 'district_id', 'upazila_id', 'line', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'district_id' => 'integer', 'upazila_id' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function full(): string
    {
        return app(Geo::class)->format($this->line, $this->district_id, $this->upazila_id);
    }
}
