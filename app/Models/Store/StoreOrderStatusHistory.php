<?php

namespace App\Models\Store;

use App\Models\Store\StoreOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreOrderStatusHistory extends Model
{
    protected $table = 'store_order_status_histories';

    protected $fillable = [
        'store_order_id', 'from_status', 'to_status', 'user_id', 'note',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'store_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
