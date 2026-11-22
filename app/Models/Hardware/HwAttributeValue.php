<?php

namespace App\Models\Hardware;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HwAttributeValue extends Model
{
    protected $table = 'hw_attribute_values';

    protected $fillable = [
        'attribute_id', 'value', 'slug', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(HwAttribute::class, 'attribute_id');
    }
}
