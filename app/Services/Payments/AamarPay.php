<?php

namespace App\Services\Payments;

use App\Enums\Service;
use App\Models\Payment;

/** See https://aamarpay.readme.io/reference/overview. */
class AamarPay extends Gateway
{
    protected function service(): Service
    {
        return Service::AamarPay;
    }

    protected function domains(): array
    {
        return ['aamarpay.com'];
    }

    public function open(Payment $payment): string
    {
        $order = $payment->order;
        $back = route('pay.return', $payment);
        $answer = $this->ask(fn ($http) => $http->asJson()->post($this->url($payment, '/jsonpost.php'), [
            'store_id' => $this->key('store_id'),
            'signature_key' => $this->key('signature_key'),
            'tran_id' => $payment->invoice,
            'amount' => (string) $payment->amount,
            'currency' => 'BDT',
            'desc' => "Order {$order->number}",
            'cus_name' => $order->name,
            'cus_email' => $this->email($payment),
            'cus_phone' => $order->phone,
            'cus_add1' => $order->address,
            'cus_country' => 'Bangladesh',
            'success_url' => $back,
            'fail_url' => $back,
            'cancel_url' => $back,
            'type' => 'json',
        ]));

        return $this->opened($answer->json('payment_url'), $answer->body());
    }

    public function paid(Payment $payment): ?PaidResult
    {
        $data = $this->ask(fn ($http) => $http->get($this->url($payment, '/api/v1/trxcheck/request.php'), [
            'request_id' => $payment->invoice, 'store_id' => $this->key('store_id'), 'signature_key' => $this->key('signature_key'), 'type' => 'json',
        ]))->json();

        if (! is_array($data) || ($data['mer_txnid'] ?? null) !== $payment->invoice || (string) ($data['status_code'] ?? '') !== '2'
            || ($data['currency_merchant'] ?? 'BDT') !== 'BDT' || blank($data['pg_txnid'] ?? null) || ! is_numeric($data['amount'] ?? null)) {
            return null;
        }

        return new PaidResult((string) $data['pg_txnid'], (float) $data['amount'], $this->clean($data['payment_type'] ?? ''),
            (string) ($data['risk_level'] ?? '0') === '1' ? 'aamarPay marks this payment as risky. Check the customer before you send the order.' : null);
    }

    private function url(Payment $payment, string $path): string
    {
        return ($payment->is_test ? 'https://sandbox.aamarpay.com' : 'https://secure.aamarpay.com').$path;
    }
}
