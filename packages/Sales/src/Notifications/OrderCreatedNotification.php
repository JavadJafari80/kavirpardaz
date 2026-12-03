<?php

namespace Packages\Sales\Notifications;

use Packages\Sales\Models\Order;
use Illuminate\Notifications\Notification;

class OrderCreatedNotification extends Notification
{
    public function __construct(public Order $order) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'order_created',
            'order_id' => $this->order->id,
            'title' => 'سفارش جدید: '.$this->order->order_number,
            'message' => 'سفارشی به مبلغ '.$this->order->total_amount.' ثبت شد.',
            'data' => [
                'order_number' => $this->order->order_number,
                'total_amount' => $this->order->total_amount,
                'status' => $this->order->status,
            ],
        ];
    }
}
