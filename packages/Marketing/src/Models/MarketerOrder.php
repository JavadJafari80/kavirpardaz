<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Packages\Customers\Models\Customer;

use Packages\Catalog\Models\Product;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketerOrder extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_DRAFT => 'پیش‌نویس',
        self::STATUS_SUBMITTED => 'ارسال‌شده',
        self::STATUS_UNDER_REVIEW => 'در حال بررسی',
        self::STATUS_APPROVED => 'تأییدشده',
        self::STATUS_REJECTED => 'ردشده',
        self::STATUS_CANCELLED => 'لغوشده',
    ];

    protected $fillable = [
        'order_number',
        'customer_id',
        'negotiation_id',
        'company_id',
        'marketer_user_id',
        'product_id',
        'status',
        'calculator_type',
        'pricing_plan_slug',
        'selection_snapshot',
        'base_amount',
        'discount_amount',
        'tax_amount',
        'final_amount',
        'approved_amount',
        'marketer_notes',
        'admin_notes',
        'status_reason',
        'is_inquiry',
        'reviewed_by',
        'submitted_at',
        'reviewed_at',
        'approved_at',
    ];

    protected $casts = [
        'selection_snapshot' => 'array',
        'base_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'approved_amount' => 'decimal:2',
        'is_inquiry' => 'boolean',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function negotiation(): BelongsTo
    {
        return $this->belongsTo(MarketerNegotiation::class, 'negotiation_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(MarketerOrderEvent::class)->orderByDesc('id');
    }

    public function commission(): HasOne
    {
        return $this->hasOne(MarketerCommission::class);
    }

    public function isEditableByMarketer(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Draft or rejected orders can be modified by the owning marketer
     * (rejected orders are reopened to draft before mutation).
     */
    public function canMarketerModify(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_REJECTED], true);
    }

    public function isLocked(): bool
    {
        return in_array($this->status, [
            self::STATUS_SUBMITTED,
            self::STATUS_UNDER_REVIEW,
            self::STATUS_APPROVED,
        ], true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function commissionBaseAmount(): string
    {
        return (string) ($this->approved_amount ?? $this->final_amount);
    }
}
