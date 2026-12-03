<?php

namespace Packages\Sales\Models;

use App\Models\User;
use Packages\Customers\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_SENT = 'sent';

    public const STATUS_VIEWED = 'viewed';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CONVERTED = 'converted';

    public const STATUS_CANCELLED = 'cancelled';

    public const CHANNEL_LEGACY = 'legacy';

    public const CHANNEL_PHONE_SUPPORT = 'phone_support';

    public const CHANNEL_WEBSITE = 'website';

    public const FAMILY_SEPIDAR = 'sepidar';

    public const FAMILY_DASHT = 'dasht';

    public const FAMILY_CLOUD = 'cloud';

    public const SMS_PENDING = 'pending';

    public const SMS_SENT = 'sent';

    public const SMS_FAILED = 'failed';

    public const STATUSES = [
        self::STATUS_DRAFT => 'پیش‌نویس',
        self::STATUS_PENDING_APPROVAL => 'در انتظار تایید',
        self::STATUS_SENT => 'صادر شده / در انتظار پرداخت',
        self::STATUS_VIEWED => 'مشاهده شده',
        self::STATUS_ACCEPTED => 'پذیرفته شده',
        self::STATUS_REJECTED => 'رد شده',
        self::STATUS_EXPIRED => 'منقضی شده',
        self::STATUS_CONVERTED => 'پرداخت‌شده',
        self::STATUS_CANCELLED => 'باطل‌شده',
    ];

    public const SOFTWARE_FAMILIES = [
        self::FAMILY_SEPIDAR => 'سپیدار',
        self::FAMILY_DASHT => 'دشت',
        self::FAMILY_CLOUD => 'سپیدار ابری',
    ];

    protected $fillable = [
        'quote_number',
        'channel',
        'software_family',
        'pricing_plan_slug',
        'customer_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'customer_company',
        'customer_address',
        'customer_national_id',
        'status',
        'subtotal',
        'discount_amount',
        'manual_discount_amount',
        'tax_amount',
        'total_amount',
        'valid_until',
        'terms',
        'internal_notes',
        'customer_notes',
        'authorized_by',
        'created_by',
        'converted_order_id',
        'document_template_type',
        'document_template_version',
        'document_template_snapshot',
        'selection_snapshot',
        'public_token_hash',
        'link_revoked_at',
        'issued_at',
        'viewed_at',
        'payment_started_at',
        'sms_status',
        'sms_attempts',
        'sms_sent_at',
        'sms_last_error',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'manual_discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'valid_until' => 'date',
        'authorized_by' => 'integer',
        'created_by' => 'integer',
        'document_template_version' => 'integer',
        'document_template_snapshot' => 'array',
        'selection_snapshot' => 'array',
        'link_revoked_at' => 'datetime',
        'issued_at' => 'datetime',
        'viewed_at' => 'datetime',
        'payment_started_at' => 'datetime',
        'sms_sent_at' => 'datetime',
        'sms_attempts' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class)->orderBy('id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    public function convertedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(QuoteEvent::class)->orderByDesc('id');
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeByCustomer(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopePhoneSupport(Builder $query): Builder
    {
        return $query->where('channel', self::CHANNEL_PHONE_SUPPORT);
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function softwareFamilyLabel(): string
    {
        return self::SOFTWARE_FAMILIES[$this->software_family] ?? (string) $this->software_family;
    }

    public function isConvertible(): bool
    {
        return $this->status === self::STATUS_ACCEPTED && is_null($this->converted_order_id);
    }

    public function isPhoneSupport(): bool
    {
        return $this->channel === self::CHANNEL_PHONE_SUPPORT;
    }

    public function isLinkActive(): bool
    {
        if (! $this->public_token_hash || $this->link_revoked_at) {
            return false;
        }

        if (in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_EXPIRED, self::STATUS_CONVERTED], true)) {
            return false;
        }

        if ($this->valid_until && $this->valid_until->endOfDay()->isPast()) {
            return false;
        }

        return true;
    }

    public function isPayable(): bool
    {
        return $this->isLinkActive()
            && is_null($this->converted_order_id)
            && in_array($this->status, [self::STATUS_SENT, self::STATUS_VIEWED, self::STATUS_ACCEPTED], true);
    }

    public function displayStatus(): string
    {
        if ($this->status === self::STATUS_CONVERTED || $this->converted_order_id) {
            return 'پرداخت‌شده';
        }

        if ($this->status === self::STATUS_CANCELLED) {
            return 'باطل‌شده';
        }

        if ($this->status === self::STATUS_EXPIRED || ($this->valid_until && $this->valid_until->endOfDay()->isPast())) {
            return 'منقضی‌شده';
        }

        if ($this->status === self::STATUS_DRAFT) {
            return 'پیش‌نویس';
        }

        if ($this->payment_started_at && ! $this->converted_order_id) {
            $order = $this->convertedOrder;
            if ($order && $order->payment_status === Order::PAYMENT_FAILED) {
                return 'پرداخت ناموفق';
            }

            return 'در انتظار پرداخت';
        }

        if ($this->status === self::STATUS_VIEWED) {
            return 'مشاهده‌شده / در انتظار پرداخت';
        }

        return 'صادر شده / در انتظار پرداخت';
    }

    public function getOutstandingAmount(): string
    {
        return bcsub((string) $this->total_amount, '0', 2);
    }
}
