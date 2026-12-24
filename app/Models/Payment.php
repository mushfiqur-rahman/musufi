<?php

namespace App\Models;

use App\Enums\Service;
use App\Services\Payments\Gateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One try to pay an order online. Only App\Actions\ConfirmOnlinePayment may mark it as paid. */
class Payment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['gateway' => Service::class, 'is_test' => 'boolean', 'paid_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'invoice';
    }

    /** The class that talks to the company this payment was opened with. */
    public function company(): Gateway
    {
        return app($this->gateway->gateway());
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
