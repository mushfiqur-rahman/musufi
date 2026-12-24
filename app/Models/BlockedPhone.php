<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlockedPhone extends Model
{
    protected $fillable = ['phone', 'reason'];

    public static function has(string $phone): bool
    {
        return static::query()->where('phone', $phone)->exists();
    }
}
