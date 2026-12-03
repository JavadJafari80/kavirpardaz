<?php

namespace Packages\Sales\Notifications;

use Packages\Sales\Models\Quote;
use Illuminate\Notifications\Notification;

class QuoteApprovalNotification extends Notification
{
    public function __construct(public Quote $quote) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'quote_approval',
            'quote_id' => $this->quote->id,
            'title' => 'بررسی پیشنهاد قیمت: '.$this->quote->quote_number,
            'message' => 'پیشنهاد قیمتی برای بررسی و تایید نیاز دارد.',
            'data' => [
                'quote_number' => $this->quote->quote_number,
                'total_amount' => $this->quote->total_amount,
            ],
        ];
    }
}
