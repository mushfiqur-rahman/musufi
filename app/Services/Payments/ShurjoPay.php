<?php

namespace App\Services\Payments;

use App\Enums\Service;
use App\Models\Payment;

/** See https://github.com/shurjopay-plugins/sp-plugin-php. */
class ShurjoPay extends Gateway
{
    protected function service(): Service
    {
        return Service::ShurjoPay;
    }

    protected function domains(): array
    {
        return ['shurjopayment.com', 'shurjopay.com.bd'];
    }

    public function open(Payment $payment): string
    {
        $order = $payment->order;
        $login = $this->login($payment);
        $back = route('pay.return', $payment);
        $answer = $this->ask(fn ($http) => $http->asJson()->withToken($login['token'])->post($this->url($payment, '/api/secret-pay'), [
            'token' => $login['token'],
            'store_id' => $login['store_id'],
            'prefix' => $this->key('prefix'),
            'currency' => 'BDT',
            'amount' => $payment->amount,
            'order_id' => $payment->invoice,
            'discount_amount' => 0,
            'disc_percent' => 0,
            'return_url' => $back,
            'cancel_url' => $back,
            'client_ip' => $order->ip ?: '127.0.0.1',
            'customer_name' => $order->name,
            'customer_phone' => $order->phone,
            'customer_email' => $this->email($payment),
            'customer_address' => $order->address,
            'customer_city' => 'Bangladesh',
            'customer_country' => 'Bangladesh',
        ]));
        $ref = $answer->json('sp_order_id');
        $url = $this->opened(is_string($ref) ? $answer->json('checkout_url') : null, $answer->json('message'));
        $payment->update(['gateway_ref' => mb_substr($ref, 0, 100)]);

        return $url;
    }

    public function paid(Payment $payment): ?PaidResult
    {
        if ($payment->gateway_ref === null) {
            return null;
        }
        $answer = $this->ask(fn ($http) => $http->asJson()->withToken($this->login($payment)['token'])
            ->post($this->url($payment, '/api/verification'), ['order_id' => $payment->gateway_ref]))->json();
        // The answer is a list with one payment.
        $data = is_array($answer) ? ($answer[0] ?? $answer) : null;

        if (! is_array($data) || (string) ($data['sp_code'] ?? '') !== '1000' || ($data['customer_order_id'] ?? null) !== $payment->invoice
            || ($data['order_id'] ?? null) !== $payment->gateway_ref
            || ($data['currency'] ?? 'BDT') !== 'BDT' || ! is_numeric($data['amount'] ?? null)) {
            return null;
        }

        return new PaidResult($payment->gateway_ref, (float) $data['amount'], $this->clean($data['method'] ?? ''));
    }

    /** @return array{token: string, store_id: mixed} */
    private function login(Payment $payment): array
    {
        $answer = $this->ask(fn ($http) => $http->asForm()->post($this->url($payment, '/api/get_token'), [
            'username' => $this->key('username'), 'password' => $this->key('password'),
        ]));
        if (! is_string($answer->json('token'))) {
            $this->fail('does not accept the username and password.');
        }

        return ['token' => $answer->json('token'), 'store_id' => $answer->json('store_id')];
    }

    private function url(Payment $payment, string $path): string
    {
        return ($payment->is_test ? 'https://sandbox.shurjopayment.com' : 'https://engine.shurjopayment.com').$path;
    }
}
