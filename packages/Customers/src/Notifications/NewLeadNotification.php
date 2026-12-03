<?php

namespace Packages\Customers\Notifications;

use Packages\Customers\Models\Lead;
use Illuminate\Notifications\Notification;

class NewLeadNotification extends Notification
{
    public function __construct(public Lead $lead) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'new_lead',
            'lead_id' => $this->lead->id,
            'title' => 'لید جدید: '.$this->lead->full_name,
            'message' => 'لید جدیدی از منبع '.$this->lead->sourceLabel.' ثبت شد.',
            'data' => [
                'full_name' => $this->lead->full_name,
                'mobile' => $this->lead->mobile,
                'source' => $this->lead->source,
                'priority' => $this->lead->priority,
            ],
        ];
    }
}
