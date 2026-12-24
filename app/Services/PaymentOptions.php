<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\Service;
use App\Models\PaymentAccount;
use App\Support\PaymentOption;
use Illuminate\Support\Facades\Auth;

/** Every way to pay that is switched on: from Settings, from Payment methods and from Connections. */
class PaymentOptions
{
    public function __construct(private readonly ShopSettings $settings, private readonly Connections $connections) {}

    /** @return list<PaymentOption> What a customer can choose at checkout. */
    public function all(): array
    {
        $online = collect(PaymentMethod::cases())->filter(fn (PaymentMethod $m) => $m->isOnline() && $this->isOffered($m->service()))
            ->map(fn (PaymentMethod $m) => new PaymentOption($m->value, $this->connections->get($m->service(), 'title') ?? $m->checkoutLabel(), $m));

        return [...$this->withoutCompany(), ...$online->values()];
    }

    /** @return list<PaymentOption> For orders that staff type in. Only a customer can open an online payment. */
    public function forStaff(): array
    {
        return array_values(collect([
            new PaymentOption('cod', PaymentMethod::Cod->label(), PaymentMethod::Cod),
            new PaymentOption('bkash', PaymentMethod::Bkash->label(), PaymentMethod::Bkash),
            new PaymentOption('nagad', PaymentMethod::Nagad->label(), PaymentMethod::Nagad),
        ])->concat($this->accounts())->all());
    }

    /** Nobody but staff may "pay" with test money. */
    public function isOffered(Service $service): bool
    {
        return $this->connections->isReady($service) && (! $this->isTest($service) || Auth::user()?->isStaff());
    }

    public function isTest(Service $service): bool
    {
        return $this->connections->get($service, 'mode') !== 'live';
    }

    /**
     * The shop must never depend on a payment company alone, or a problem there stops all orders.
     *
     * @return list<PaymentOption>
     */
    public function withoutCompany(): array
    {
        $options = $this->settings->get('payment.cod') ? [new PaymentOption('cod', PaymentMethod::Cod->label(), PaymentMethod::Cod)] : [];
        foreach ([PaymentMethod::Bkash, PaymentMethod::Nagad] as $method) {
            if (filled($number = $this->settings->get("payment.{$method->value}_number"))) {
                $options[] = new PaymentOption($method->value, $method->label(), $method, $number);
            }
        }

        return [...$options, ...$this->accounts()];
    }

    /** @return list<PaymentOption> */
    private function accounts(): array
    {
        return PaymentAccount::query()->active()->get()
            ->map(fn (PaymentAccount $a) => new PaymentOption("account-{$a->id}", $a->name, PaymentMethod::Account, $a->number, $a->details))->all();
    }
}
