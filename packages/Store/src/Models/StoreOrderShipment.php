<?php

namespace Packages\Store\Models;

use Packages\Store\Models\StoreOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreOrderShipment extends Model
{
    protected $table = 'store_order_shipments';

    protected $fillable = [
        'store_order_id', 'shipping_method_id', 'status', 'tracking_code',
        'shipping_amount', 'address_snapshot', 'shipped_at', 'delivered_at',
    ];

    protected $casts = [
        'shipping_amount' => 'decimal:2',
        'address_snapshot' => 'array',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'store_order_id');
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(StoreShippingMethod::class, 'shipping_method_id');
    }
}
