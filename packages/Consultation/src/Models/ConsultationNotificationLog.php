<?php

namespace Packages\Consultation\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationNotificationLog extends Model
{
    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'reservation_id',
        'event',
        'channel',
        'status',
        'recipient',
        'message',
        'payload',
        'error',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
