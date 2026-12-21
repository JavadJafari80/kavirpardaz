<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Packages\Customers\Models\Customer;

use Packages\Catalog\Models\Product;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketerNegotiation extends Model
{
    use SoftDeletes;

    public const STATUS_NEW = 'new';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_QUOTED = 'quoted';

    public const STATUS_WON = 'won';

    public const STATUS_LOST = 'lost';

    public const STATUSES = [
        self::STATUS_NEW => 'جدید',
        self::STATUS_IN_PROGRESS => 'در حال مذاکره',
        self::STATUS_QUOTED => 'پیشنهاد ارسال‌شده',
        self::STATUS_WON => 'موفق',
        self::STATUS_LOST => 'ناموفق',
    ];

    protected $fillable = [
        'customer_id',
        'marketer_user_id',
        'status',
        'purchase_probability',
        'estimated_amount',
        'notes',
        'negotiation_date',
        'interested_product_id',
        'source',
        'lead_id',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'marketer_user_id' => 'integer',
        'purchase_probability' => 'integer',
        'estimated_amount' => 'decimal:2',
        'negotiation_date' => 'date',
        'interested_product_id' => 'integer',
        'lead_id' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }

    public function interestedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'interested_product_id');
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(
            Company::class,
            'marketer_negotiation_company',
            'negotiation_id',
            'company_id'
        )->withTimestamps();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(MarketerOrder::class, 'negotiation_id')->orderByDesc('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(MarketerCustomerActivity::class, 'negotiation_id')
            ->orderByDesc('activity_date')
            ->orderByDesc('id');
    }

    public function scopeOwnedByMarketer(Builder $query, int $marketerUserId): Builder
    {
        return $query->where('marketer_user_id', $marketerUserId);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ($this->status ?: '—');
    }

    public function hasCompany(int $companyId): bool
    {
        return $this->companies()->where('companies.id', $companyId)->exists();
    }

    public function latestOrder(): ?MarketerOrder
    {
        if ($this->relationLoaded('orders')) {
            return $this->orders->sortByDesc('id')->first();
        }

        return $this->orders()->orderByDesc('id')->first();
    }

    public function hasOrder(): bool
    {
        if ($this->relationLoaded('orders')) {
            return $this->orders->isNotEmpty();
        }

        return $this->orders()->exists();
    }

    public function hasOrderSentToAdmin(): bool
    {
        $locked = [
            MarketerOrder::STATUS_SUBMITTED,
            MarketerOrder::STATUS_UNDER_REVIEW,
            MarketerOrder::STATUS_APPROVED,
        ];

        if ($this->relationLoaded('orders')) {
            return $this->orders->contains(fn (MarketerOrder $order) => in_array($order->status, $locked, true));
        }

        return $this->orders()->whereIn('status', $locked)->exists();
    }

    public function canMarketerEdit(): bool
    {
        return ! $this->hasOrderSentToAdmin();
    }

    public function canCreateOrder(): bool
    {
        return ! $this->hasOrder();
    }
}
