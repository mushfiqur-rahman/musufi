<?php

namespace App\Services;

use App\Enums\DeliveryZone;
use App\Enums\FaqTopic;
use App\Models\Faq;
use Illuminate\Support\Collection;

/** Questions people ask before ordering, answered from the current settings so they are never out of date. */
class ShopAnswers
{
    public function __construct(private readonly ShopSettings $settings, private readonly PaymentOptions $options) {}

    /** @return list<array{topic: FaqTopic, q: string, a: string}> */
    public function all(): array
    {
        $methods = collect($this->options->all())->pluck('label')->unique()->implode(', ');

        return [
            ['topic' => FaqTopic::Delivery, 'q' => __('How much is the delivery charge, and how long does it take?'), 'a' => $this->delivery()],
            ['topic' => FaqTopic::Payment, 'q' => __('How can I pay?'), 'a' => __('You can pay with: :methods.', ['methods' => $methods])],
            ['topic' => FaqTopic::Ordering, 'q' => __('Do I need an account to order?'), 'a' => __('No. Your name, mobile number and address are enough. We call you to confirm before sending.')],
            ['topic' => FaqTopic::Delivery, 'q' => __('How do I know where my order is?'), 'a' => __('Open "Track order" and type your order number and phone number.')],
        ];
    }

    /**
     * These and the ones the owner wrote, for the questions page. Topics without a question are left out.
     *
     * @return Collection<string, Collection<int, array{topic: FaqTopic, q: string, a: string}>>
     */
    public function byTopic(): Collection
    {
        $written = Faq::query()->published()->get()->map(fn (Faq $f) => ['topic' => $f->topic, 'q' => $f->question, 'a' => $f->answer]);
        $all = collect($this->all())->concat($written)->groupBy(fn (array $item) => $item['topic']->value);

        return collect(FaqTopic::cases())->mapWithKeys(fn (FaqTopic $t) => [$t->value => $all->get($t->value)])->filter();
    }

    public function delivery(): string
    {
        $text = collect(DeliveryZone::cases())
            ->map(fn (DeliveryZone $z) => $z->label().' '.taka($this->settings->get("delivery.{$z->value}_fee")).' ('.$this->settings->get("delivery.{$z->value}_days").')')
            ->implode(', ').(app()->getLocale() === 'bn' ? '।' : '.');
        $free = $this->settings->get('delivery.free_over');

        return $free === null ? $text : $text.' '.__('Free delivery on orders over :amount', ['amount' => taka($free)]).(app()->getLocale() === 'bn' ? '।' : '.');
    }
}
