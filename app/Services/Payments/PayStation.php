<?php

namespace App\Services\Payments;

use App\Enums\Service;
use App\Models\Payment;

/** See https://paystation.com.bd/documentation. */
class PayStation extends Gateway
{
    protected function service(): Service
    {
        return Service::PayStation;
    }

    protected function domains(): array
    {
        return ['paystation.com.bd'];
    }

    public function open(Payment $payment): string
    {
        $order = $payment->order;
        $answer = $this->ask(fn ($http) => $http->asForm()->post($this->url($payment, '/initiate-payment'), [
            'merchantId' => $this->key('merchant_id'),
            'password' => $this->key('password'),
            'invoice_number' => $payment->invoice,
            'currency' => 'BDT',
            'payment_amount' => $payment->amount,
            'pay_with_charge' => $this->key('charge') === 'customer' ? 1 : 0,
            'reference' => $order->number,
            'cust_name' => $order->name,
            'cust_phone' => $order->phone,
            'cust_email' => $this->email($payment),
            'cust_address' => $order->address,
            'callback_url' => route('pay.return', $payment),
        ]));

        return $this->opened((string) $answer->json('status_code') === '200' ? $answer->json('payment_url') : null, $answer->json('message'));
    }

    public function paid(Payment $payment): ?PaidResult
    {
        $answer = $this->ask(fn ($http) => $http->asForm()->withHeaders(['merchantId' => $this->key('merchant_id')])
            ->post($this->url($payment, '/transaction-status'), ['invoice_number' => $payment->invoice]));
        $data = $answer->json('data');

        if ((string) $answer->json('status_code') !== '200' || ! is_array($data)
            || ($data['invoice_number'] ?? null) !== $payment->invoice
            || strtolower((string) ($data['trx_status'] ?? '')) !== 'success'
            || blank($data['trx_id'] ?? null) || ! is_numeric($data['payment_amount'] ?? null)) {
            return null;
        }

        return new PaidResult((string) $data['trx_id'], (float) $data['payment_amount'], $this->clean($data['payment_method'] ?? ''));
    }

    private function url(Payment $payment, string $path): string
    {
        return ($payment->is_test ? 'https://sandbox.paystation.com.bd' : 'https://api.paystation.com.bd').$path;
    }
}
