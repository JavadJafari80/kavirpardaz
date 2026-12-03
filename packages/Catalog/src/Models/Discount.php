<?php

namespace Packages\Catalog\Models;

use Packages\Sales\Models\QuoteItem;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'value',
        'min_order_amount',
        'max_discount_amount',
        'usage_limit',
        'used_count',
        'effective_from',
        'effective_to',
        'requires_authorization',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'max_discount_amount' => 'decimal:2',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'requires_authorization' => 'boolean',
        'is_active' => 'boolean',
        'created_by' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class); // reserved for future discount allocation
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeEffectiveOn(Builder $query, $date = null): Builder
    {
        $date = $date ?? today();

        return $query->where('effective_from', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date);
            });
    }

    public function scopeForCode(Builder $query, string $code): Builder
    {
        return $query->where('code', $code);
    }

    public function isApplicableTo(decimal|float|int $amount): bool
    {
        return bccomp((string) $amount, (string) $this->min_order_amount, 2) >= 0;
    }

    public function hasUsageRemaining(): bool
    {
        if ($this->usage_limit === null) {
            return true;
        }

        return (int) $this->used_count < (int) $this->usage_limit;
    }
}
