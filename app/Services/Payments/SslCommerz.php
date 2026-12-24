<?php

namespace App\Services\Payments;

use App\Enums\Service;
use App\Models\Payment;

/** See https://developer.sslcommerz.com/doc/v4/ and https://github.com/sslcommerz/SSLCommerz-Laravel. */
class SslCommerz extends Gateway
{
    protected function service(): Service
    {
        return Service::SslCommerz;
    }

    protected function domains(): array
    {
        return ['sslcommerz.com'];
    }

    public function open(Payment $payment): string
    {
        $order = $payment->order;
        $back = route('pay.return', $payment);
        $answer = $this->ask(fn ($http) => $http->asForm()->post($this->url($payment, '/gwprocess/v4/api.php'), [
            'store_id' => $this->key('store_id'),
            'store_passwd' => $this->key('password'),
            'total_amount' => $payment->amount,
            'currency' => 'BDT',
            'tran_id' => $payment->invoice,
            'success_url' => $back,
            'fail_url' => $back,
            'cancel_url' => $back,
            'ipn_url' => route('pay.notify'),
            'cus_name' => mb_substr($order->name, 0, 50),
            'cus_email' => mb_substr($this->email($payment), 0, 50),
            'cus_phone' => $order->phone,
            'cus_add1' => mb_substr($order->address, 0, 50),
            'cus_city' => 'Bangladesh',
            'cus_postcode' => '1000',
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'num_of_item' => 1,
            'product_name' => "Order {$order->number}",
            'product_category' => 'Food',
            'product_profile' => 'physical-goods',
        ]));

        return $this->opened($answer->json('status') === 'SUCCESS' ? $answer->json('GatewayPageURL') : null, $answer->json('failedreason'));
    }

    public function paid(Payment $payment): ?PaidResult
    {
        // SSLCommerz only takes these in the address. See Gateway::ask() for why that is safe here.
        $answer = $this->ask(fn ($http) => $http->get($this->url($payment, '/validator/api/merchantTransIDvalidationAPI.php'), [
            'tran_id' => $payment->invoice, 'store_id' => $this->key('store_id'), 'store_passwd' => $this->key('password'), 'format' => 'json',
        ]));
        // One entry for each card or wallet the customer tried.
        $paid = collect((array) $answer->json('element'))->first(fn ($e) => is_array($e)
            && in_array($e['status'] ?? null, ['VALID', 'VALIDATED'], true)
            && ($e['tran_id'] ?? null) === $payment->invoice
            && ($e['currency_type'] ?? $e['currency'] ?? 'BDT') === 'BDT'
            && filled($e['bank_tran_id'] ?? null) && is_numeric($e['amount'] ?? null));

        return $paid === null ? null : new PaidResult(
            (string) $paid['bank_tran_id'], (float) $paid['amount'], $this->clean($paid['card_type'] ?? ''),
            (string) ($paid['risk_level'] ?? '0') === '1' ? 'SSLCommerz marks this payment as risky. Check the customer before you send the order.' : null,
        );
    }

    private function url(Payment $payment, string $path): string
    {
        return ($payment->is_test ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com').$path;
    }
}
