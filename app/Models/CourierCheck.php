<?php

namespace App\Models;

use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** What couriers know about a phone number. Filled by App\Services\CourierHistory. */
class CourierCheck extends Model
{
    use MassPrunable;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['risk' => RiskLevel::class, 'couriers' => 'array', 'reasons' => 'array'];
    }

    public function percent(): int
    {
        return $this->total ? (int) round($this->delivered * 100 / $this->total) : 0;
    }

    /** Old answers are removed every day, see routes/console.php. */
    public function prunable(): Builder
    {
        return static::query()->where('updated_at', '<', now()->subDays(180));
    }
}
