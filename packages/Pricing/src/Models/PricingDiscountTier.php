<?php

namespace Packages\Pricing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PricingDiscountTier extends Model
{
    use HasFactory;

    protected $table = 'pricing_discount_tiers';

    protected $fillable = [
        'pricing_plan_id',
        'min_modules',
        'max_modules',
        'discount_percent',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'pricing_plan_id' => 'integer',
        'min_modules' => 'integer',
        'max_modules' => 'integer',
        'discount_percent' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class, 'pricing_plan_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function matchesCount(int $moduleCount): bool
    {
        if ($moduleCount < (int) $this->min_modules) {
            return false;
        }

        if ($this->max_modules === null) {
            return true;
        }

        return $moduleCount <= (int) $this->max_modules;
    }

    public function label(): string
    {
        $max = $this->max_modules === null ? 'به بالا' : (string) $this->max_modules;

        return sprintf('%d تا %s ماژول — %d٪', (int) $this->min_modules, $max, (int) $this->discount_percent);
    }
}
