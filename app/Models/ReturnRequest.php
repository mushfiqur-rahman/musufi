<?php

namespace App\Models;

use App\Enums\ModerationStatus;
use App\Enums\ReturnReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnRequest extends Model
{
    protected $fillable = ['reason', 'details'];

    protected function casts(): array
    {
        return ['reason' => ReturnReason::class, 'status' => ModerationStatus::class];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
