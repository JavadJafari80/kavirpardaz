<?php

namespace Packages\Store\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoreOrder extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING_PAYMENT = 'pending_payment';

    public const STATUS_PAYMENT_PROCESSING = 'payment_processing';

    public const STATUS_PAID = 'paid';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_PENDING_PAYMENT => 'در انتظار پرداخت',
        self::STATUS_PAYMENT_PROCESSING => 'در حال پردازش پرداخت',
        self::STATUS_PAID => 'پرداخت شده',
        self::STATUS_PROCESSING => 'در حال پردازش',
        self::STATUS_COMPLETED => 'تکمیل شده',
        self::STATUS_CANCELLED => 'لغو شده',
        self::STATUS_REFUNDED => 'بازپرداخت شده',
    ];

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PROCESSING = 'processing';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_FAILED = 'failed';

    public const PAYMENT_REFUNDED = 'refunded';

    public const FULFILLMENT_PENDING = 'pending';

    public const FULFILLMENT_PROCESSING = 'processing';

    public const FULFILLMENT_COMPLETED = 'completed';

    public const FULFILLMENT_CANCELLED = 'cancelled';

    protected $table = 'store_orders';

    protected $fillable = [
        'order_number', 'tracking_code', 'store_customer_id', 'user_id',
        'status', 'payment_status', 'fulfillment_status', 'inventory_commit_status',
        'subtotal', 'discount_amount', 'tax_amount', 'shipping_amount', 'total_amount', 'paid_amount',
        'buyer_name', 'buyer_mobile', 'buyer_company', 'buyer_national_id', 'coupon_code',
        'snapshot', 'internal_notes', 'paid_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'snapshot' => 'array',
        'paid_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(StoreCustomer::class, 'store_customer_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StoreOrderItem::class, 'store_order_id')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StorePayment::class, 'store_order_id')->orderByDesc('id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(StoreOrderShipment::class, 'store_order_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(StoreOrderStatusHistory::class, 'store_order_id');
    }

    public function canTransitionTo(string $newStatus): bool
    {
        $allowed = [
            self::STATUS_PENDING_PAYMENT => [self::STATUS_PAYMENT_PROCESSING, self::STATUS_PAID, self::STATUS_CANCELLED],
            self::STATUS_PAYMENT_PROCESSING => [self::STATUS_PAID, self::STATUS_CANCELLED, self::STATUS_PENDING_PAYMENT],
            self::STATUS_PAID => [self::STATUS_PROCESSING, self::STATUS_COMPLETED, self::STATUS_REFUNDED, self::STATUS_CANCELLED],
            self::STATUS_PROCESSING => [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
            self::STATUS_COMPLETED => [self::STATUS_REFUNDED],
            self::STATUS_CANCELLED => [],
            self::STATUS_REFUNDED => [],
        ];

        return in_array($newStatus, $allowed[$this->status] ?? [], true);
    }

    public function isFullyPaid(): bool
    {
        return bccomp((string) $this->paid_amount, (string) $this->total_amount, 2) >= 0;
    }

    public function isPayable(): bool
    {
        return ! $this->isFullyPaid()
            && ! in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_REFUNDED], true);
    }

    /**
     * Payment authorization after tracking possession is proven:
     * - Guest orders (no user_id): tracking alone is enough.
     * - User-bound orders: only the owning authenticated user may pay.
     */
    public function mayBePaidBy(?User $actor): bool
    {
        if (! $this->isPayable()) {
            return false;
        }

        if ($this->user_id === null) {
            return true;
        }

        return $actor !== null && (int) $actor->id === (int) $this->user_id;
    }

    public function getCurrency(): string
    {
        return (string) ($this->snapshot['currency'] ?? config('store.currency_label', 'تومان'));
    }

    public static function findByTracking(string $orderNumber, string $trackingCode): ?self
    {
        return static::query()
            ->where('order_number', $orderNumber)
            ->where('tracking_code', $trackingCode)
            ->first();
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereIn('payment_status', [self::PAYMENT_UNPAID, self::PAYMENT_PROCESSING]);
    }
}
