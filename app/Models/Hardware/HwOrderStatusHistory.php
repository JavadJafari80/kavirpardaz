<?php

namespace App\Models\Hardware;

use Packages\Sales\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HwOrderStatusHistory extends Model
{
    protected $table = 'hw_order_status_histories';

    protected $fillable = [
        'order_id', 'from_status', 'to_status', 'user_id', 'note',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
