<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreAttributeValue extends Model
{
    protected $table = 'store_attribute_values';

    protected $fillable = [
        'attribute_id', 'value', 'slug', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(StoreAttribute::class, 'attribute_id');
    }
}
