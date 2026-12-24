<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the shop about a new order. */
class NewOrder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("New order {$this->order->number}")
            ->greeting("New order {$this->order->number}")
            ->line($this->plain($this->order->name).", {$this->order->phone}")
            ->line($this->plain($this->order->address));
        foreach ($this->order->items as $item) {
            $mail->line("{$item->product_name}, {$item->variant_label} x {$item->qty}");
        }

        return $mail->line('Total: '.taka($this->order->total))
            ->action('Open the order', route('admin.orders.show', $this->order));
    }

    /** Emails are written in Markdown, so without this a customer could put a link in their name. */
    private function plain(string $text): string
    {
        return str_replace(['[', ']', '<', '>', '*', '_', '`', '\\', '|'], ' ', $text);
    }
}
