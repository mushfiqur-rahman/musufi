<?php

namespace App\Models;

use App\Enums\Service;
use Illuminate\Database\Eloquent\Model;

/** Keys of one outside service. Read and write through App\Services\Connections. */
class Connection extends Model
{
    protected $primaryKey = 'service';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /** Never part of JSON output or a dump of the model. */
    protected $hidden = ['secrets'];

    protected function casts(): array
    {
        return ['service' => Service::class, 'is_active' => 'boolean', 'secrets' => 'encrypted:array', 'worked_at' => 'datetime'];
    }
}
