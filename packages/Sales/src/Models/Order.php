<?php

namespace Packages\Sales\Models;

use App\Models\Payment;
use App\Models\User;
use Packages\Customers\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    public const SOURCE_CHECKOUT = 'checkout';

    public const SOURCE_QUOTE = 'quote';

    public const SOURCE_MANUAL = 'manual';

    /** سفارش جلسه مشاوره (ماژول رزرو) */
    public const SOURCE_CONSULTATION = 'consultation';

    /** سفارش فروشگاه سخت‌افزار */
    public const SOURCE_HARDWARE = 'hardware';

    /** شارژ کیف پول کاربر */
    public const SOURCE_WALLET_TOPUP = 'wallet_topup';

    /** سفارش آموزش آنلاین (ویدئو، فصل، ماژول، دوره یا مجموعه) */
    public const SOURCE_EDUCATION = 'education';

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

    public const PAYMENT_STATUSES = [
        self::PAYMENT_UNPAID => 'نپرداخت شده',
        self::PAYMENT_PROCESSING => 'در حال پردازش',
        self::PAYMENT_PAID => 'پرداخت شده',
        self::PAYMENT_FAILED => 'ناموفق',
        self::PAYMENT_REFUNDED => 'بازپرداخت شده',
    ];

    public const FULFILLMENT_PENDING = 'pending';

    public const FULFILLMENT_PROCESSING = 'processing';

    public const FULFILLMENT_COMPLETED = 'completed';

    public const FULFILLMENT_CANCELLED = 'cancelled';

    protected $fillable = [
        'order_number',
        'tracking_code',
        'customer_id',
        'user_id',
        'assigned_user_id',
        'quote_id',
        'source',
        'status',
        'payment_status',
        'fulfillment_status',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'shipping_amount',
        'total_amount',
        'inventory_commit_status',
        'paid_amount',
        'buyer_name',
        'buyer_mobile',
        'buyer_company',
        'buyer_national_id',
        'buyer_type',
        'buyer_company_national_id',
        'buyer_address',
        'buyer_postal_code',
        'snapshot',
        'internal_notes',
        'terms',
        'paid_at',
        'document_template_type',
        'document_template_version',
        'document_template_snapshot',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'user_id' => 'integer',
        'assigned_user_id' => 'integer',
        'quote_id' => 'integer',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'snapshot' => 'array',
        'paid_at' => 'datetime',
        'document_template_version' => 'integer',
        'document_template_snapshot' => 'array',
    ];

    public function isHardwareOrder(): bool
    {
        return $this->source === self::SOURCE_HARDWARE;
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function quote()
    {
        return $this->belongsTo(Quote::class, 'quote_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->orderByDesc('created_at');
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeByPaymentStatus(Builder $query, string $status): Builder
    {
        return $query->where('payment_status', $status);
    }

    public function scopeByCustomer(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereIn('payment_status', [self::PAYMENT_UNPAID, self::PAYMENT_PROCESSING]);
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

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getPaymentStatusLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? $this->payment_status;
    }

    public function getOutstandingAmount(): string
    {
        return bcsub((string) $this->total_amount, (string) $this->paid_amount, 2);
    }

    public function isFullyPaid(): bool
    {
        return bccomp((string) $this->paid_amount, (string) $this->total_amount, 2) >= 0;
    }

    /**
     * The order can still receive a new payment attempt.
     */
    public function isPayable(): bool
    {
        return ! $this->isFullyPaid()
            && ! in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_REFUNDED], true);
    }

    public function getBuyerDisplayName(): string
    {
        return $this->buyer_name ?: ($this->customer?->full_name ?? '—');
    }

    public function getBuyerDisplayMobile(): string
    {
        return $this->buyer_mobile ?: ($this->customer?->mobile ?? '—');
    }

    public function getCurrency(): string
    {
        return (string) ($this->snapshot['currency'] ?? 'تومان');
    }

    /**
     * Resolves an order for guest/customer pages by order number and the
     * unguessable tracking code; returns null when either does not match.
     */
    public static function findByTracking(string $orderNumber, string $trackingCode): ?self
    {
        return self::query()
            ->where('order_number', $orderNumber)
            ->where('tracking_code', $trackingCode)
            ->first();
    }

    public function generateTrackingCode(): string
    {
        if ($this->tracking_code) {
            return $this->tracking_code;
        }

        $this->tracking_code = strtoupper(\Illuminate\Support\Str::random(12));
        $this->save();

        return $this->tracking_code;
    }
}
