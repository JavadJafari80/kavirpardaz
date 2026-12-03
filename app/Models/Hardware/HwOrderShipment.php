<?php

namespace App\Models\Hardware;

use Packages\Sales\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HwOrderShipment extends Model
{
    protected $table = 'hw_order_shipments';

    protected $fillable = [
        'order_id', 'shipping_method_id', 'status', 'tracking_code',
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
        return $this->belongsTo(Order::class);
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(HwShippingMethod::class, 'shipping_method_id');
    }
}
