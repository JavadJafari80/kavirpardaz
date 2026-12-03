<?php

namespace App\Notifications;

use Packages\Sales\Models\Order;
use Illuminate\Notifications\Notification;

class PaymentFailedNotification extends Notification
{
    public function __construct(public Order $order) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'payment_failed',
            'order_id' => $this->order->id,
            'title' => 'پرداخت ناموفق: '.$this->order->order_number,
            'message' => 'پرداخت سفارش '.$this->order->order_number.' ناموفق بود.',
            'data' => [
                'order_number' => $this->order->order_number,
            ],
        ];
    }
}
