<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Thanks the customer for an order. Anyone can type someone else's email at
 * checkout, so nothing the customer wrote (name, address, note) is repeated
 * here: that keeps the shop's address from being used to send people messages.
 */
class OrderReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Order $order, private readonly ?string $replyTo = null) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order;
        $mail = (new MailMessage)
            ->subject(__('We have your order :number', ['number' => $order->number]))
            ->greeting(__('Thank you for your order'))
            ->line(__('Order number').': '.$order->number);
        if (filled($this->replyTo)) {
            $mail->replyTo($this->replyTo);
        }
        foreach ($order->items as $item) {
            $mail->line("{$item->product_name}, {$item->variant_label} × ".num($item->qty).': '.taka($item->unit_price * $item->qty));
        }
        $mail->line(__('Delivery').': '.taka($order->delivery_fee));
        if ($order->discount > 0) {
            $mail->line(__('Discount').': -'.taka($order->discount));
        }

        return $mail
            ->line(__('Total').': '.taka($order->total).' ('.$order->paymentLabel().')')
            ->line(__('We will call you to confirm before sending.'))
            ->action(__('Track order'), route('track'))
            ->line(__('To track it, use this order number and the phone number you ordered with.'));
    }
}
