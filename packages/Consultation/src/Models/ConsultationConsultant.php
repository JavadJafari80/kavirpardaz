<?php

namespace Packages\Consultation\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationConsultant extends Model
{
    protected $fillable = [
        'name',
        'title',
        'user_id',
        'is_active',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * مشاور پیش‌فرض (نسخه اول تک‌مشاوره؛ آماده توسعه به چند مشاور)
     */
    public static function defaultConsultant(): ?self
    {
        return self::where('is_active', true)->orderBy('id')->first();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
