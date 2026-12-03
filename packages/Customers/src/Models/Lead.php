<?php

namespace Packages\Customers\Models;

use App\Models\ActivityLog;
use Packages\Sales\Models\Quote;
use App\Models\User;
use Packages\Catalog\Models\Product;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Lead extends Model
{
    use HasFactory;

    public const SOURCE_WEBSITE = 'website';

    public const SOURCE_CONFIGURATOR = 'configurator';

    public const SOURCE_CONSULTATION = 'consultation';

    public const SOURCE_DEMO = 'demo';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCES = [
        self::SOURCE_WEBSITE => 'قالب وب سایت',
        self::SOURCE_CONFIGURATOR => 'پیکربندی قیمت',
        self::SOURCE_CONSULTATION => 'درخواست مشاوره',
        self::SOURCE_DEMO => 'درخواست نمایش یا دِمو',
        self::SOURCE_MANUAL => 'ثبت دستی',
    ];

    public const STATUS_NEW = 'new';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_QUALIFIED = 'qualified';

    public const STATUS_CONVERTED = 'converted';

    public const STATUS_LOST = 'lost';

    public const STATUSES = [
        self::STATUS_NEW => 'جدید',
        self::STATUS_CONTACTED => 'تماس گرفته شده',
        self::STATUS_QUALIFIED => 'تایید شده',
        self::STATUS_CONVERTED => 'تبدیل شده',
        self::STATUS_LOST => 'منقضی/مردود',
    ];

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    public const PRIORITY_URGENT = 'urgent';

    public const PRIORITIES = [
        self::PRIORITY_LOW => 'کم',
        self::PRIORITY_MEDIUM => 'متوسط',
        self::PRIORITY_HIGH => 'بالا',
        self::PRIORITY_URGENT => 'فوری',
    ];

    public const CONVERSION_CUSTOMER = 'customer';

    public const CONVERSION_QUOTE = 'quote';

    protected $fillable = [
        'full_name',
        'company_name',
        'mobile',
        'email',
        'national_id',
        'source',
        'status',
        'priority',
        'assigned_user_id',
        'product_id',
        'interested_service',
        'estimated_value',
        'follow_up_date',
        'internal_notes',
        'converted_customer_id',
        'converted_quote_id',
        'conversion_type',
    ];

    protected $casts = [
        'assigned_user_id' => 'integer',
        'product_id' => 'integer',
        'estimated_value' => 'decimal:2',
        'converted_customer_id' => 'integer',
        'converted_quote_id' => 'integer',
        'follow_up_date' => 'date',
    ];

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function convertedCustomer()
    {
        return $this->belongsTo(Customer::class, 'converted_customer_id');
    }

    public function convertedQuote()
    {
        return $this->belongsTo(Quote::class, 'converted_quote_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'converted_customer_id');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    public function scopeBySource(Builder $query, string $source): Builder
    {
        return $query->where('source', $source);
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeByPriority(Builder $query, string $priority): Builder
    {
        return $query->where('priority', $priority);
    }

    public function scopeUnassigned(Builder $query): Builder
    {
        return $query->whereNull('assigned_user_id');
    }

    public function scopeDueFollowUp(Builder $query): Builder
    {
        return $query->whereNotNull('follow_up_date')
            ->where('follow_up_date', '<=', today())
            ->whereIn('status', [self::STATUS_NEW, self::STATUS_CONTACTED, self::STATUS_QUALIFIED]);
    }

    public function getSourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getPriorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? $this->priority;
    }

    public function isConvertible(): bool
    {
        return in_array($this->status, [self::STATUS_NEW, self::STATUS_CONTACTED, self::STATUS_QUALIFIED], true);
    }
}
