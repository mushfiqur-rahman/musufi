<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Marks an order as paid, but only after the payment company itself says so. Safe to run
 * many times: the customer's return, the notification and the timer all use it.
 */
class ConfirmOnlinePayment
{
    /** @return bool Whether this payment is paid. */
    public function handle(Payment $payment): bool
    {
        if ($payment->paid_at !== null) {
            return true;
        }
        $result = $payment->company()->paid($payment);
        if ($result === null) {
            return false;
        }
        if ($result->amount < $payment->amount) {
            ActivityLog::record('payment.wrong_amount', $payment->invoice, ['expected' => $payment->amount, 'paid' => $result->amount]);

            return false;
        }

        return DB::transaction(function () use ($payment, $result) {
            // The order is locked first, so two payments for it are handled one after the other.
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->paid_at !== null) {
                return true;
            }
            if (Payment::query()->where('gateway', $payment->gateway)->where('trx_id', $result->trxId)->exists()) {
                ActivityLog::record('payment.used_twice', $payment->invoice, ['trx_id' => $result->trxId]);

                return false;
            }
            $payment->update(['paid_at' => now(), 'trx_id' => $result->trxId, 'method' => mb_substr($result->method, 0, 30)]);

            $note = ($payment->is_test ? 'TEST, no real money: ' : '')."Paid {$payment->amount} taka online with ".($result->method ?: $payment->gateway->label()).", transaction {$result->trxId}.";
            if ($order->payment_status === PaymentStatus::Unpaid) {
                $method = PaymentMethod::from($payment->gateway->value);
                $order->update([
                    'payment_method' => $method, 'payment_name' => $order->payment_method === $method ? $order->payment_name : null, 'payment_status' => PaymentStatus::Paid,
                    'paid_amount' => min($order->total, $order->paid_amount + $payment->amount), 'payment_ref' => mb_substr($result->trxId, 0, 60),
                ]);
            } else {
                $note .= ' The order was already paid, so give this money back.';
            }
            if ($result->warning) {
                $note .= ' '.$result->warning;
            }
            if (in_array($order->status->value, $order->status::lost(), true)) {
                $note .= ' The order was already cancelled or returned, so give this money back.';
            }
            $order->events()->create(['status' => $order->status, 'note' => $note]);
            ActivityLog::record('payment.received', $order->number, ['amount' => $payment->amount, 'trx_id' => $result->trxId, 'test' => $payment->is_test]);

            return true;
        });
    }
}
