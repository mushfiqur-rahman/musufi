<?php

namespace App\Services\Payments;

use App\Enums\Service;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/** bKash's own checkout, version 2, without a saved agreement. See https://developer.bka.sh/docs/tokenized-without-agreement. */
class BkashOnline extends Gateway
{
    protected function service(): Service
    {
        return Service::BkashOnline;
    }

    protected function domains(): array
    {
        return ['bkash.com', 'bka.sh'];
    }

    public function open(Payment $payment): string
    {
        $answer = $this->call($payment, '/payment/create', [
            'payerReference' => $payment->order->number,
            'callbackURL' => route('pay.return', $payment),
            'amount' => (string) $payment->amount,
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $payment->invoice,
        ]);
        $ref = $answer['paymentId'] ?? null;
        $url = $this->opened(is_string($ref) ? ($answer['bkashURL'] ?? $answer['bKashURL'] ?? null) : null, $answer['errorMessageEn'] ?? null);
        $payment->update(['gateway_ref' => $ref]);

        return $url;
    }

    /** The customer only allows the payment. The money moves when we "execute" it, so that is done here. */
    public function paid(Payment $payment): ?PaidResult
    {
        if ($payment->gateway_ref === null) {
            return null;
        }
        $id = ['paymentId' => $payment->gateway_ref];
        $data = $this->call($payment, '/query/payment', $id);
        // No money is taken for an order that has been cancelled or paid in another way since.
        if (($data['transactionStatus'] ?? null) === 'Initiated' && ($data['verificationStatus'] ?? null) === 'Complete' && $payment->order->canBePaidOnline()) {
            $this->call($payment, '/payment/execute', $id);
            $data = $this->call($payment, '/query/payment', $id);
        }

        if (($data['transactionStatus'] ?? null) !== 'Completed' || ($data['paymentId'] ?? null) !== $payment->gateway_ref
            || ($data['merchantInvoice'] ?? null) !== $payment->invoice || ($data['currency'] ?? null) !== 'BDT'
            || blank($data['trxId'] ?? null) || ! is_numeric($data['amount'] ?? null)) {
            return null;
        }

        return new PaidResult((string) $data['trxId'], (float) $data['amount'], 'bKash');
    }

    /** @return array<string, mixed> bKash explains a refusal in the answer, so a refusal is not an error here. */
    private function call(Payment $payment, string $path, array $data): array
    {
        $token = $this->token($payment);
        $answer = $this->ask(fn ($http) => $http->asJson()->withHeaders(['Authorization' => $token, 'X-App-Key' => $this->key('app_key')])
            ->post($this->url($payment, $path), $data));

        return (array) $answer->json();
    }

    /** bKash blocks a shop that asks for more than two tokens in an hour, so one is kept for 50 minutes. */
    private function token(Payment $payment): string
    {
        $login = [$this->key('username'), $this->key('password'), $this->key('app_key'), $this->key('app_secret')];
        $name = 'bkash.token.'.hash('sha256', json_encode([$payment->is_test, ...$login]));
        if ($kept = Cache::get($name)) {
            return Crypt::decryptString($kept);
        }
        $token = $this->ask(fn ($http) => $http->asJson()->withHeaders(['username' => $login[0], 'password' => $login[1]])
            ->post($this->url($payment, '/auth/grant-token'), ['app_key' => $login[2], 'app_secret' => $login[3]]))->json('id_token');
        if (! is_string($token) || $token === '') {
            $this->fail('does not accept the keys.');
        }
        Cache::put($name, Crypt::encryptString($token), now()->addMinutes(50));

        return $token;
    }

    private function url(Payment $payment, string $path): string
    {
        return ($payment->is_test ? 'https://tokenized.sandbox.bka.sh' : 'https://tokenized.pay.bka.sh').'/v2/tokenized-checkout'.$path;
    }
}
