<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Packages\Sales\Models\Order;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletHold extends Model
{
    public const STATUS_HELD = 'held';

    public const STATUS_CAPTURED = 'captured';

    public const STATUS_RELEASED = 'released';

    protected $fillable = [
        'wallet_id',
        'order_id',
        'amount',
        'status',
        'idempotency_key',
        'wallet_transaction_id',
        'captured_at',
        'released_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'captured_at' => 'datetime',
        'released_at' => 'datetime',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'wallet_transaction_id');
    }
}
