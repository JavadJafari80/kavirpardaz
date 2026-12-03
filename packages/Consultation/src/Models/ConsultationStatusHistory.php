<?php

namespace Packages\Consultation\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ConsultationStatusHistory extends Model
{
    protected $fillable = [
        'reservation_id',
        'from_status',
        'to_status',
        'user_id',
        'note',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fromLabel(): string
    {
        return $this->from_status ? (ConsultationReservation::STATUSES[$this->from_status] ?? $this->from_status) : '—';
    }

    public function toLabel(): string
    {
        return ConsultationReservation::STATUSES[$this->to_status] ?? $this->to_status;
    }
}
