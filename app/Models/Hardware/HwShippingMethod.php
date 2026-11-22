<?php

namespace App\Models\Hardware;

use Illuminate\Database\Eloquent\Model;

class HwShippingMethod extends Model
{
    protected $table = 'hw_shipping_methods';

    protected $fillable = [
        'name', 'code', 'type', 'base_price', 'price_per_kg', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'price_per_kg' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];
}
