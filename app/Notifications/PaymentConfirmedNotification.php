<?php

namespace App\Notifications;

use Packages\Sales\Models\Order;
use Illuminate\Notifications\Notification;

class PaymentConfirmedNotification extends Notification
{
    public function __construct(public Order $order) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'payment_confirmed',
            'order_id' => $this->order->id,
            'title' => 'پرداخت تایید شد: '.$this->order->order_number,
            'message' => 'مبلغ '.$this->order->paid_amount.' برای سفارش '.$this->order->order_number.' پرداخت شد.',
            'data' => [
                'order_number' => $this->order->order_number,
                'paid_amount' => $this->order->paid_amount,
            ],
        ];
    }
}
