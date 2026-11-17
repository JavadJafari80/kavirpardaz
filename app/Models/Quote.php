<?php

namespace App\Models;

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

    public const STATUSES = [
        self::STATUS_DRAFT => 'پیش‌نویس',
        self::STATUS_PENDING_APPROVAL => 'در انتظار تایید',
        self::STATUS_SENT => 'ارسال شده',
        self::STATUS_VIEWED => 'مشاهده شده',
        self::STATUS_ACCEPTED => 'پذیرفته شده',
        self::STATUS_REJECTED => 'رد شده',
        self::STATUS_EXPIRED => 'منقضی شده',
        self::STATUS_CONVERTED => 'تبدیل به سفارش',
    ];

    protected $fillable = [
        'quote_number',
        'customer_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'customer_company',
        'customer_address',
        'status',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'valid_until',
        'terms',
        'authorized_by',
        'created_by',
        'converted_order_id',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'valid_until' => 'date',
        'authorized_by' => 'integer',
        'created_by' => 'integer',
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

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeByCustomer(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isConvertible(): bool
    {
        return $this->status === self::STATUS_ACCEPTED && is_null($this->converted_order_id);
    }

    public function getOutstandingAmount(): string
    {
        return bcsub((string) $this->total_amount, '0', 2);
    }
}
