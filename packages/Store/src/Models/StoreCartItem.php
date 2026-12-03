<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreCartItem extends Model
{
    protected $table = 'store_cart_items';

    protected $fillable = [
        'cart_id', 'product_id', 'variation_id', 'quantity', 'display_unit_price',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'display_unit_price' => 'decimal:2',
    ];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(StoreCart::class, 'cart_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(StoreProductVariation::class, 'variation_id');
    }
}
