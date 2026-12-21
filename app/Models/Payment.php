<?php

namespace App\Models;

use App\Contracts\GatewayPayable;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model implements GatewayPayable
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_PENDING => 'در انتظار تایید',
        self::STATUS_SUCCESS => 'موفق',
        self::STATUS_FAILED => 'ناموفق',
        self::STATUS_CANCELLED => 'لغو شده',
        self::STATUS_REFUNDED => 'بازپرداخت شده',
    ];

    public const GATEWAY_SADAD = 'sadad';

    protected $fillable = [
        'transaction_reference',
        'order_id',
        'customer_id',
        'gateway',
        'amount',
        'gateway_amount',
        'currency',
        'source_currency',
        'status',
        'gateway_response_code',
        'gateway_transaction_id',
        'verify_response',
        'gateway_response',
        'callback_signature',
        'paid_at',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'customer_id' => 'integer',
        'amount' => 'decimal:2',
        'gateway_amount' => 'integer',
        'verify_response' => 'array',
        'paid_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeByGateway(Builder $query, string $gateway): Builder
    {
        return $query->where('gateway', $gateway);
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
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
        return $this->id;
    }
}
