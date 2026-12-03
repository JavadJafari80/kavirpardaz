<?php

namespace Packages\Consultation\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationReservationTopic extends Model
{
    protected $fillable = [
        'reservation_id',
        'topic_id',
        'title_snapshot',
        'price_snapshot',
        'sort',
    ];

    protected $casts = [
        'price_snapshot' => 'integer',
        'sort' => 'integer',
    ];
}
