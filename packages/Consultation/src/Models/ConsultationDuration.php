<?php

namespace Packages\Consultation\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationDuration extends Model
{
    protected $fillable = [
        'minutes',
        'title',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'minutes' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('minutes');
    }
}
