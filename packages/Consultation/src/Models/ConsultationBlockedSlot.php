<?php

namespace Packages\Consultation\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationBlockedSlot extends Model
{
    public const KIND_HOLIDAY = 'holiday';

    public const KIND_BLOCK = 'block';

    public const KIND_LEAVE = 'leave';

    public const KINDS = [
        self::KIND_HOLIDAY => 'تعطیل رسمی',
        self::KIND_BLOCK => 'مسدودسازی',
        self::KIND_LEAVE => 'مرخصی مشاور',
    ];

    protected $fillable = [
        'kind',
        'date',
        'start_time',
        'end_time',
        'consultant_id',
        'reason',
        'user_id',
    ];

    protected $casts = [
        'date' => 'date',
    ];
}
