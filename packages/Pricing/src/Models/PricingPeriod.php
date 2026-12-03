<?php

namespace Packages\Pricing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A subscription period of a plan (e.g. 6/12 months) defined by the admin.
 *
 * `free_months` implements rules like "12-month subscription includes 2 free
 * months": the plan pays `months - free_months` billed months. It is data
 * driven — no product-specific hardcoding.
 */
class PricingPeriod extends Model
{
    protected $fillable = [
        'pricing_plan_id',
        'name',
        'months',
        'free_months',
        'discount_percent',
        'is_default',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'pricing_plan_id' => 'integer',
        'months' => 'integer',
        'free_months' => 'integer',
        'discount_percent' => 'decimal:2',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class, 'pricing_plan_id');
    }

    public function optionPrices(): HasMany
    {
        return $this->hasMany(PricingOptionPrice::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('months')->orderBy('id');
    }

    public function billedMonths(): int
    {
        return max(1, max($this->months, 0) - max($this->free_months, 0));
    }

    public function label(): string
    {
        return $this->name ?: ($this->months.' ماهه');
    }
}
