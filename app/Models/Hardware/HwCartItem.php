<?php

namespace App\Models\Hardware;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HwCartItem extends Model
{
    protected $table = 'hw_cart_items';

    protected $fillable = [
        'cart_id', 'product_id', 'variation_id', 'quantity', 'display_unit_price',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'display_unit_price' => 'decimal:2',
    ];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(HwCart::class, 'cart_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(HwProduct::class, 'product_id');
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(HwProductVariation::class, 'variation_id');
    }
}
