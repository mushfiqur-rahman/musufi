<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentOptions;
use Illuminate\Support\Str;

/** Opens a payment for what is still due on an order. The amount comes from the database. */
class StartOnlinePayment
{
    public function __construct(private readonly PaymentOptions $options, private readonly ConfirmOnlinePayment $confirm) {}

    /** @return string|null Where the customer pays. Null when an earlier try turns out to be paid already. */
    public function handle(Order $order): ?string
    {
        // Someone who paid and closed the page too early must not pay twice.
        foreach (Payment::query()->where('order_id', $order->id)->whereNull('paid_at')->latest('id')->limit(3)->get() as $earlier) {
            if ($this->confirm->handle($earlier)) {
                return null;
            }
        }
        $service = $order->payment_method->service();
        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'gateway' => $service,
            'invoice' => $order->number.Str::upper(Str::random(8)),
            'amount' => $order->amountDue(),
            'is_test' => $this->options->isTest($service),
        ]);

        return $payment->company()->open($payment);
    }
}
