<?php

namespace Packages\Pricing\Models;

use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\TaxRate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PricingPlan extends Model
{
    use HasFactory;

    public const CATEGORY_SYSTEM = 'system';

    public const CATEGORY_SUBSYSTEM = 'subsystem';

    public const CATEGORY_OPTIONAL_FEATURE = 'optional_feature';

    public const CATEGORY_ADDON = 'addon';

    public const CATEGORIES = [
        self::CATEGORY_SYSTEM => 'سیستم‌ها',
        self::CATEGORY_SUBSYSTEM => 'زیرسیستم‌ها',
        self::CATEGORY_OPTIONAL_FEATURE => 'امکانات جانبی',
        self::CATEGORY_ADDON => 'افزودنی‌ها',
    ];

    public const TYPE_STANDARD = 'standard';

    public const TYPE_CUSTOM_BUNDLE = 'custom_bundle';

    public const PLAN_TYPES = [
        self::TYPE_STANDARD => 'طرح استاندارد',
        self::TYPE_CUSTOM_BUNDLE => 'بسته اختصاصی (سؤال‌محور)',
    ];

    public const BILLING_ONE_TIME = 'one_time';

    public const BILLING_MONTHLY = 'monthly';

    protected $fillable = [
        'product_id',
        'tax_rate_id',
        'name',
        'slug',
        'description',
        'currency',
        'badge',
        'level',
        'type',
        'base_price',
        'discount_percent',
        'promo_is_active',
        'promo_label',
        'concurrent_discount_percent',
        'concurrent_discount_amount',
        'concurrent_discount_label',
        'concurrent_trigger_module_ids',
        'user_count',
        'company_count',
        'is_active',
        'is_featured',
        'sort_order',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'tax_rate_id' => 'integer',
        'base_price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'promo_is_active' => 'boolean',
        'concurrent_discount_percent' => 'decimal:2',
        'concurrent_discount_amount' => 'decimal:2',
        'concurrent_trigger_module_ids' => 'array',
        'user_count' => 'integer',
        'company_count' => 'integer',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => app(\Packages\Catalog\Services\SoftwareHubService::class)->forgetCache());
        static::deleted(fn () => app(\Packages\Catalog\Services\SoftwareHubService::class)->forgetCache());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function periods(): HasMany
    {
        return $this->hasMany(PricingPeriod::class)->orderBy('sort_order')->orderBy('months')->orderBy('id');
    }

    public function activePeriods(): HasMany
    {
        return $this->periods()->where('is_active', true);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(PricingModule::class)
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(PricingOption::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function packages(): HasMany
    {
        return $this->hasMany(PricingPackage::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function discountTiers(): HasMany
    {
        return $this->hasMany(PricingDiscountTier::class)
            ->orderBy('min_modules')
            ->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function isCustomBundle(): bool
    {
        return $this->type === self::TYPE_CUSTOM_BUNDLE;
    }

    /**
     * The period shown first in the UI; falls back to the shortest active one.
     */
    public function defaultPeriod(): ?PricingPeriod
    {
        $periods = $this->activePeriods->sortByDesc('is_default')->values();

        return $periods->first();
    }

    /**
     * Finds an active period of this plan by its month length.
     */
    public function periodByMonths(int $months): ?PricingPeriod
    {
        return $this->activePeriods->firstWhere('months', $months);
    }

    public function getCategoryLabel(string $category): string
    {
        return self::CATEGORIES[$category] ?? $category;
    }

    /**
     * @return array<int, int>
     */
    public function concurrentTriggerIds(): array
    {
        return array_values(array_map(
            'intval',
            array_filter((array) ($this->concurrent_trigger_module_ids ?? []))
        ));
    }
}
