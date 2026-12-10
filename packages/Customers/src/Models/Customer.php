<?php

namespace Packages\Customers\Models;

use App\Models\ActivityLog;
use Packages\Marketing\Models\CustomerOwnershipTransfer;
use Packages\Marketing\Models\MarketerCustomerActivity;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use Packages\Sales\Models\Quote;
use App\Models\User;
use App\Services\Security\SensitiveIdentity;
use Packages\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPE_INDIVIDUAL = 'individual';

    public const TYPE_COMPANY = 'company';

    public const TYPE_BUSINESS = 'business';

    public const TYPES = [
        self::TYPE_INDIVIDUAL => 'شخص حقیقی',
        self::TYPE_COMPANY => 'شخص حقوقی',
        self::TYPE_BUSINESS => 'تجاری',
    ];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_BLOCKED = 'blocked';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'فعال',
        self::STATUS_INACTIVE => 'غیرفعال',
        self::STATUS_BLOCKED => 'مسدود',
    ];

    public const SOURCE_MARKETER = 'marketer';

    public const NEGOTIATION_NEW = 'new';

    public const NEGOTIATION_IN_PROGRESS = 'in_progress';

    public const NEGOTIATION_QUOTED = 'quoted';

    public const NEGOTIATION_WON = 'won';

    public const NEGOTIATION_LOST = 'lost';

    public const NEGOTIATION_STATUSES = [
        self::NEGOTIATION_NEW => 'جدید',
        self::NEGOTIATION_IN_PROGRESS => 'در حال مذاکره',
        self::NEGOTIATION_QUOTED => 'پیشنهاد ارسال‌شده',
        self::NEGOTIATION_WON => 'موفق',
        self::NEGOTIATION_LOST => 'ناموفق',
    ];

    protected $fillable = [
        'full_name',
        'first_name',
        'last_name',
        'company_name',
        'mobile',
        'email',
        'national_id',
        'national_id_hash',
        'company_national_id',
        'company_national_id_hash',
        'registration_code',
        'economic_code',
        'economic_code_hash',
        'type',
        'address',
        'postal_code',
        'company_address',
        'company_postal_code',
        'assigned_user_id',
        'marketer_user_id',
        'status',
        'notes',
        'purchase_probability',
        'estimated_amount',
        'negotiation_notes',
        'negotiation_date',
        'negotiation_status',
        'interested_product_id',
        'source',
        'lead_id',
    ];

    protected $casts = [
        'assigned_user_id' => 'integer',
        'marketer_user_id' => 'integer',
        'purchase_probability' => 'integer',
        'estimated_amount' => 'decimal:2',
        'negotiation_date' => 'date',
    ];

    protected $hidden = [
        'national_id_hash',
        'company_national_id_hash',
        'economic_code_hash',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $customer) {
            $customer->national_id = SensitiveIdentity::normalizeDigits($customer->national_id);
            $customer->company_national_id = SensitiveIdentity::normalizeDigits($customer->company_national_id);
            $customer->economic_code = SensitiveIdentity::normalizeDigits($customer->economic_code);

            $customer->national_id_hash = SensitiveIdentity::hash($customer->national_id);
            $customer->company_national_id_hash = SensitiveIdentity::hash($customer->company_national_id);
            $customer->economic_code_hash = SensitiveIdentity::hash($customer->economic_code);
        });
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }

    public function interestedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'interested_product_id');
    }

    public function linkedLead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function ownershipTransfers(): HasMany
    {
        return $this->hasMany(CustomerOwnershipTransfer::class)->orderByDesc('id');
    }

    public function marketerActivities(): HasMany
    {
        return $this->hasMany(MarketerCustomerActivity::class)->orderByDesc('activity_date')->orderByDesc('id');
    }

    public function marketerOrders(): HasMany
    {
        return $this->hasMany(MarketerOrder::class)->orderByDesc('id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class)->orderByDesc('created_at');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->orderByDesc('created_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('created_at');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class)->orderByDesc('created_at');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ActivityLog::class)
            ->where(function ($query) {
                $query->where('subject_type', self::class)
                    ->orWhere('module', 'crm');
            })
            ->orderByDesc('created_at');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeOwnedByMarketer(Builder $query, int $marketerUserId): Builder
    {
        return $query->where('marketer_user_id', $marketerUserId);
    }

    public function getFullDisplayName(): string
    {
        if ($this->company_name) {
            return $this->full_name.' ('.$this->company_name.')';
        }

        return $this->full_name;
    }

    public function getTypeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function negotiationStatusLabel(): string
    {
        return self::NEGOTIATION_STATUSES[$this->negotiation_status] ?? ($this->negotiation_status ?: '—');
    }

    public function getTotalSpent(): string
    {
        return $this->orders()->where('payment_status', 'paid')->sum('total_amount');
    }

    public function maskedNationalId(): ?string
    {
        return SensitiveIdentity::mask($this->national_id);
    }

    public function maskedMobile(): ?string
    {
        if (! $this->mobile) {
            return null;
        }

        $m = preg_replace('/\D+/', '', $this->mobile) ?: $this->mobile;
        if (strlen($m) < 7) {
            return '****';
        }

        return substr($m, 0, 4).'***'.substr($m, -4);
    }
}
