<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreProductAttributeValue extends Model
{
    protected $table = 'store_product_attribute_value';

    public $timestamps = false;

    protected $fillable = [
        'product_id', 'attribute_id', 'attribute_value_id', 'custom_value',
        'sort_order', 'show_on_product', 'is_filterable',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'show_on_product' => 'boolean',
        'is_filterable' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(StoreAttribute::class, 'attribute_id');
    }

    public function value(): BelongsTo
    {
        return $this->belongsTo(StoreAttributeValue::class, 'attribute_value_id');
    }

    public function displayValue(): string
    {
        return $this->value?->value ?? (string) $this->custom_value;
    }
}
