<?php

namespace App\Models;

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

    protected $fillable = [
        'full_name',
        'company_name',
        'mobile',
        'email',
        'national_id',
        'type',
        'address',
        'assigned_user_id',
        'status',
        'notes',
    ];

    protected $casts = [
        'assigned_user_id' => 'integer',
    ];

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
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

    public function getTotalSpent(): string
    {
        return $this->orders()->where('payment_status', 'paid')->sum('total_amount');
    }
}
