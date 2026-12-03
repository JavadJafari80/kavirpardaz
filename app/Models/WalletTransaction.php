<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Packages\Sales\Models\Order;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class WalletTransaction extends Model
{
    public const TYPE_DEPOSIT = 'deposit';

    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_REFUND = 'refund';

    public const TYPE_CONSULTATION_REFUND = 'consultation_refund';

    public const TYPE_MANUAL_CREDIT = 'manual_credit';

    public const TYPE_MANUAL_DEBIT = 'manual_debit';

    public const TYPE_COMMISSION_CREDIT = 'commission_credit';

    public const TYPE_PAYOUT_DEBIT = 'payout_debit';

    public const TYPE_PAYOUT_RELEASE = 'payout_release';

    public const TYPE_ADJUSTMENT_CREDIT = 'adjustment_credit';

    public const TYPE_ADJUSTMENT_DEBIT = 'adjustment_debit';

    public const TYPE_COMMISSION_REVERSAL = 'commission_reversal';

    public const DIRECTION_CREDIT = 'credit';

    public const DIRECTION_DEBIT = 'debit';

    public const STATUS_PENDING = 'pending';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const TYPES = [
        self::TYPE_DEPOSIT => 'شارژ کیف پول',
        self::TYPE_PURCHASE => 'پرداخت با کیف پول',
        self::TYPE_REFUND => 'بازپرداخت',
        self::TYPE_CONSULTATION_REFUND => 'بازگشت وجه لغو مشاوره',
        self::TYPE_MANUAL_CREDIT => 'افزایش توسط مدیر',
        self::TYPE_MANUAL_DEBIT => 'کسر توسط مدیر',
        self::TYPE_COMMISSION_CREDIT => 'پورسانت بازاریابی',
        self::TYPE_PAYOUT_DEBIT => 'رزرو/برداشت تسویه',
        self::TYPE_PAYOUT_RELEASE => 'آزادسازی رزرو تسویه',
        self::TYPE_ADJUSTMENT_CREDIT => 'اصلاح افزایش',
        self::TYPE_ADJUSTMENT_DEBIT => 'اصلاح کسر',
        self::TYPE_COMMISSION_REVERSAL => 'برگشت پورسانت',
    ];

    public const STATUSES = [
        self::STATUS_PENDING => 'در انتظار',
        self::STATUS_COMPLETED => 'انجام‌شده',
        self::STATUS_FAILED => 'ناموفق',
        self::STATUS_CANCELLED => 'لغوشده',
    ];

    protected $fillable = [
        'uuid',
        'wallet_id',
        'type',
        'direction',
        'amount',
        'balance_before',
        'balance_after',
        'status',
        'description',
        'reference_type',
        'reference_id',
        'payment_id',
        'order_id',
        'actor_user_id',
        'idempotency_key',
        'meta',
        'completed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'meta' => 'array',
        'completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $row) {
            if (empty($row->uuid)) {
                $row->uuid = (string) Str::uuid();
            }
        });
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isCredit(): bool
    {
        return $this->direction === self::DIRECTION_CREDIT;
    }
}
