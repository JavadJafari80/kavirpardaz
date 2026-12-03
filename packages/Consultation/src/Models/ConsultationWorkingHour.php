<?php

namespace Packages\Consultation\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationWorkingHour extends Model
{
    protected $fillable = [
        'day_of_week',
        'start_time',
        'end_time',
        'capacity',
        'buffer_minutes',
        'is_active',
        'note',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'capacity' => 'integer',
        'buffer_minutes' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * برچسب فارسی روز هفته بر اساس شماره Carbon (0=یکشنبه … 6=شنبه)
     */
    public static function dayLabels(): array
    {
        return [
            6 => 'شنبه',
            0 => 'یکشنبه',
            1 => 'دوشنبه',
            2 => 'سه‌شنبه',
            3 => 'چهارشنبه',
            4 => 'پنجشنبه',
            5 => 'جمعه',
        ];
    }

    public function dayLabel(): string
    {
        return self::dayLabels()[$this->day_of_week] ?? '—';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
