<?php

namespace App\Services\Payments;

use App\Enums\Service;
use App\Models\Payment;
use App\Services\Connections;
use App\Services\ShopSettings;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * One payment company. To add another: write a class like the ones in this
 * folder, then add a case to App\Enums\Service and App\Enums\PaymentMethod.
 * Checkout, the admin and the checks for paid orders need no change.
 */
abstract class Gateway
{
    public function __construct(protected readonly Connections $connections, private readonly ShopSettings $settings) {}

    abstract protected function service(): Service;

    /** The company's own website names. Customers are never sent anywhere else. */
    abstract protected function domains(): array;

    /** Opens a payment and returns the address of the page where the customer pays. */
    abstract public function open(Payment $payment): string;

    /** Asks the company itself. Null when it is not paid. Never use what the browser or a notification says. */
    abstract public function paid(Payment $payment): ?PaidResult;

    protected function key(string $name): string
    {
        return (string) $this->connections->get($this->service(), $name);
    }

    protected function http(): PendingRequest
    {
        return Http::acceptJson()->connectTimeout(5)->timeout(30);
    }

    /**
     * Some companies want the password in the address, and a network error repeats
     * the address. So errors are replaced by one that is safe to write in a log.
     *
     * @param  Closure(PendingRequest): Response  $request
     */
    protected function ask(Closure $request): Response
    {
        try {
            $answer = $request($this->http());
        } catch (ConnectionException) {
            $this->fail('could not be reached.');
        }
        if ($answer->failed()) {
            $this->fail("answered with code {$answer->status()}.");
        }

        return $answer;
    }

    /** @param  mixed  $url  From the company's answer. */
    protected function opened(mixed $url, mixed $reason = null): string
    {
        $parts = is_string($url) ? (parse_url($url) ?: []) : [];
        $host = strtolower($parts['host'] ?? '');
        $isTheirs = collect($this->domains())->contains(fn (string $d) => $host === $d || str_ends_with($host, ".{$d}"));
        if (! $isTheirs || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user'])) {
            $this->fail('did not open a payment. '.$this->clean($reason));
        }
        $this->connections->worked($this->service());

        return $url;
    }

    protected function fail(string $problem): never
    {
        $problem = $this->service()->label().' '.trim($problem);
        $this->connections->failed($this->service(), $problem);
        throw new RuntimeException($problem);
    }

    protected function clean(mixed $text): string
    {
        return is_string($text) ? mb_substr(trim(preg_replace('/[^\p{L}\p{N} .,:_-]/u', '', mb_scrub($text))), 0, 100) : '';
    }

    /** Every company asks for an email, and most customers do not give one. */
    protected function email(Payment $payment): string
    {
        return $payment->order->email ?: ($this->settings->get('contact.email') ?: config('mail.from.address'));
    }
}
