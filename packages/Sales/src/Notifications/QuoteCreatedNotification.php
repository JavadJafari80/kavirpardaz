<?php

namespace Packages\Sales\Notifications;

use Packages\Sales\Models\Quote;
use Illuminate\Notifications\Notification;

class QuoteCreatedNotification extends Notification
{
    public function __construct(public Quote $quote) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'quote_created',
            'quote_id' => $this->quote->id,
            'title' => 'پیشنهاد قیمت جدید: '.$this->quote->quote_number,
            'message' => 'پیشنهاد قیمتی به مبلغ '.$this->quote->total_amount.' ایجاد شد.',
            'data' => [
                'quote_number' => $this->quote->quote_number,
                'total_amount' => $this->quote->total_amount,
                'status' => $this->quote->status,
            ],
        ];
    }
}
