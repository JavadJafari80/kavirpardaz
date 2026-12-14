<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StoreInventoryMovement extends Model
{
    protected $table = 'store_inventory_movements';

    protected $fillable = [
        'warehouse_id', 'product_id', 'variation_id', 'movement_type',
        'quantity_delta', 'quantity_before', 'quantity_after', 'reference_type', 'reference_id',
        'reason', 'user_id',
    ];

    protected $casts = [
        'quantity_delta' => 'integer',
        'quantity_before' => 'integer',
        'quantity_after' => 'integer',
    ];

    public function typeLabel(): string
    {
        return match ($this->movement_type) {
            'sale' => 'کسر موجودی',
            'receipt' => 'افزایش موجودی',
            'adjustment' => 'اصلاح موجودی',
            default => (string) $this->movement_type,
        };
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
