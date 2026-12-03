<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoreProductVariation extends Model
{
    use SoftDeletes;

    protected $table = 'store_product_variations';

    protected $fillable = [
        'product_id', 'sku', 'label', 'option_map', 'price', 'sale_price',
        'manage_stock', 'stock_qty', 'image_path', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'option_map' => 'array',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'manage_stock' => 'boolean',
        'stock_qty' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }

    public function effectiveUnitPrice(string $fallback): string
    {
        if ($this->sale_price !== null) {
            return (string) $this->sale_price;
        }

        if ($this->price !== null) {
            return (string) $this->price;
        }

        return $fallback;
    }
}
