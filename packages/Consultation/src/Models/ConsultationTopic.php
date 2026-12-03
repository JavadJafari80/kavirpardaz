<?php

namespace Packages\Consultation\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationTopic extends Model
{
    protected $fillable = [
        'title',
        'description',
        'icon',
        'suggested_duration_minutes',
        'base_price',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'suggested_duration_minutes' => 'integer',
        'base_price' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
