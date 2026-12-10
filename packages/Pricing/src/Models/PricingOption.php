<?php

namespace Packages\Pricing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PricingOption extends Model
{
    use HasFactory;

    public const TYPE_FIXED = 'fixed';

    public const TYPE_SYSTEM_SUM_MULTIPLIER = 'system_sum_multiplier';

    public const TYPES = [
        self::TYPE_FIXED => 'مبلغ ثابت برای هر واحد',
        self::TYPE_SYSTEM_SUM_MULTIPLIER => 'تعداد × جمع قیمت سیستم‌های اصلی انتخاب‌شده',
        self::TYPE_PER_USER => 'تعداد × قیمت هر کاربر اضافه',
    ];

    public const TYPE_PER_USER = 'per_user';

    protected $fillable = [
        'pricing_plan_id',
        'name',
        'description',
        'type',
        'required_module_id',
        'unit_label',
        'unit_price',
        'discount_percent',
        'billing_mode',
        'min_quantity',
        'max_quantity',
        'default_quantity',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'pricing_plan_id' => 'integer',
        'required_module_id' => 'integer',
        'unit_price' => 'decimal:2',
        'discount_percent' => 'integer',
        'billing_mode' => 'string',
        'min_quantity' => 'integer',
        'max_quantity' => 'integer',
        'default_quantity' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class, 'pricing_plan_id');
    }

    public function requiredModule(): BelongsTo
    {
        return $this->belongsTo(PricingModule::class, 'required_module_id');
    }

    public function periodPrices(): HasMany
    {
        return $this->hasMany(PricingOptionPrice::class);
    }

    public function isSystemSumMultiplier(): bool
    {
        return $this->type === self::TYPE_SYSTEM_SUM_MULTIPLIER;
    }

    public function isPerUser(): bool
    {
        return $this->type === self::TYPE_PER_USER;
    }

    public function isRecurring(): bool
    {
        return $this->billing_mode === PricingPlan::BILLING_MONTHLY;
    }

    /**
     * The effective unit price for a period, honouring per-period overrides.
     */
    public function unitPriceFor(?PricingPeriod $period = null): string
    {
        if ($period) {
            $override = $this->periodPrices->firstWhere('pricing_period_id', (int) $period->id);

            if ($override) {
                return (string) bcadd((string) $override->unit_price, '0', 2);
            }
        }

        return (string) bcadd((string) $this->unit_price, '0', 2);
    }

    public function hasDiscount(): bool
    {
        return (int) ($this->discount_percent ?? 0) > 0;
    }

    /**
     * List unit price after the per-option promotional discount.
     */
    public function effectiveUnitPrice(?PricingPeriod $period = null): string
    {
        return $this->applyDiscountPercent($this->unitPriceFor($period));
    }

    public function applyDiscountPercent(string $price): string
    {
        $percent = max(0, min(100, (int) ($this->discount_percent ?? 0)));

        if ($percent <= 0) {
            return $price;
        }

        if ($percent >= 100) {
            return '0.00';
        }

        $discount = bcdiv(bcmul($price, (string) $percent, 4), '100', 2);

        return bcsub($price, $discount, 2);
    }

    public function clampQuantity(int $quantity): int
    {
        if ($quantity <= 0) {
            return 0;
        }

        $quantity = max($quantity, (int) $this->min_quantity);

        return min($quantity, (int) $this->max_quantity);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
