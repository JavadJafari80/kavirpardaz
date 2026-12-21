<?php

namespace Packages\Store\Models;

use App\Contracts\GatewayPayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorePayment extends Model implements GatewayPayable
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REFUNDED = 'refunded';

    protected $table = 'store_payments';

    protected $fillable = [
        'transaction_reference', 'store_order_id', 'store_customer_id',
        'gateway', 'amount', 'gateway_amount', 'currency', 'source_currency', 'status',
        'gateway_response_code', 'gateway_transaction_id',
        'verify_response', 'gateway_response', 'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'gateway_amount' => 'integer',
        'verify_response' => 'array',
        'paid_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'store_order_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(StoreCustomer::class, 'store_customer_id');
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }

    public function gatewayTransactionReference(): string
    {
        return (string) $this->transaction_reference;
    }

    public function gatewayAmount(): string
    {
        return (string) $this->amount;
    }

    public function gatewayName(): ?string
    {
        return $this->gateway;
    }

    public function gatewayReturnKey(): int|string
    {
        // Opaque reference — never expose sequential primary keys in return URLs.
        return $this->transaction_reference;
    }

    public function getRouteKeyName(): string
    {
        return 'transaction_reference';
    }
}
