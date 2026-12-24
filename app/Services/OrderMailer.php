<?php

namespace App\Services;

use App\Models\Order;
use App\Notifications\NewOrder;
use App\Notifications\OrderReceived;
use Illuminate\Notifications\Notification as Message;
use Illuminate\Support\Facades\Notification;

/**
 * Emails about orders. They are sent after the page has been answered, so a slow
 * or broken mail server never keeps a customer waiting or loses an order.
 */
class OrderMailer
{
    public function __construct(private readonly ShopSettings $settings) {}

    public function thankCustomer(Order $order, string $locale): void
    {
        $this->send($order->email, (new OrderReceived($order, $this->settings->get('contact.email')))->locale($locale));
    }

    public function tellShop(Order $order): void
    {
        $this->send($this->settings->get('contact.email'), (new NewOrder($order))->locale('en'));
    }

    private function send(?string $email, Message $message): void
    {
        if (filled($email)) {
            defer(fn () => rescue(fn () => Notification::route('mail', $email)->notify($message)));
        }
    }
}
