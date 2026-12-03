<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreInventoryStock extends Model
{
    protected $table = 'store_inventory_stocks';

    protected $fillable = [
        'warehouse_id', 'product_id', 'variation_id',
        'quantity_on_hand', 'quantity_reserved',
    ];

    protected $casts = [
        'quantity_on_hand' => 'integer',
        'quantity_reserved' => 'integer',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(StoreWarehouse::class, 'warehouse_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }

    public function sellable(): int
    {
        return max(0, $this->quantity_on_hand - $this->quantity_reserved);
    }
}
