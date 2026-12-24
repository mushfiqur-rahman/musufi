<?php

namespace App\Models;

use App\Enums\DeliveryZone;
use App\Enums\ModerationStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    /** Days after delivery in which a return can be asked for. */
    public const RETURN_DAYS = 3;

    /** Orders are only written by actions and services, never from raw request input. */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'zone' => DeliveryZone::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'delivered_at' => 'datetime',
            'ad_ids' => 'array',
            'sale_reported_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    /** Tries to pay online. */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }

    public function returnRequest(): HasOne
    {
        return $this->hasOne(ReturnRequest::class);
    }

    public function scopeSales(Builder $query): void
    {
        $query->whereNotIn('status', OrderStatus::lost());
    }

    public function amountDue(): int
    {
        return $this->payment_status === PaymentStatus::Unpaid ? $this->total - $this->paid_amount : 0;
    }

    /** The name the customer saw at checkout. */
    public function paymentLabel(): string
    {
        return $this->payment_name ?? $this->payment_method->label();
    }

    public function canBePaidOnline(): bool
    {
        return $this->payment_method->isOnline() && $this->amountDue() > 0
            && ! in_array($this->status->value, OrderStatus::lost(), true);
    }

    /** Customers can cancel by themselves only before we confirm by phone, and not when we have to send money back. */
    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === OrderStatus::New && $this->payment_status !== PaymentStatus::Paid;
    }

    public function canRequestReturn(): bool
    {
        return $this->status === OrderStatus::Delivered
            && $this->delivered_at?->gt(now()->subDays(self::RETURN_DAYS))
            && $this->returnRequest === null;
    }

    public function hasOpenReturn(): bool
    {
        return $this->returnRequest?->status === ModerationStatus::Pending;
    }
}
