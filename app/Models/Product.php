<?php

namespace App\Models;

use App\Helpers\GeneralHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPE_MAIN = 'main';

    public const TYPE_SOFTWARE = 'software';

    public const TYPE_SYSTEM = 'system';

    public const TYPE_SUBSYSTEM = 'subsystem';

    public const TYPE_OPTIONAL_FEATURE = 'optional_feature';

    public const TYPE_ADDITIONAL_SERVICE = 'additional_service';

    public const TYPE_BUNDLE = 'bundle';

    public const TYPE_PHYSICAL = 'physical';

    /** انواع مجاز کاتالوگ نرم‌افزار — سخت‌افزار فیزیکی در فروشگاه store_* است */
    public const TYPES = [
        self::TYPE_MAIN => 'نرم‌افزار اصلی',
        self::TYPE_SOFTWARE => 'نرم‌افزار',
        self::TYPE_SYSTEM => 'سیستم',
        self::TYPE_SUBSYSTEM => 'زیرسیستم',
        self::TYPE_OPTIONAL_FEATURE => 'ویژگی‌های اختیاری',
        self::TYPE_ADDITIONAL_SERVICE => 'خدمت‌های تکمیلی',
        self::TYPE_BUNDLE => 'بسته/پکیج',
    ];

    public const TYPE_LABELS = [
        self::TYPE_PHYSICAL => 'سخت‌افزار',
    ] + self::TYPES;

    public const PRICE_FIXED = 'fixed';

    public const PRICE_FROM = 'from';

    public const PRICE_INQUIRY = 'inquiry';

    public const FULFILLMENT_COMPANY = 'company_stock';

    public const FULFILLMENT_SUPPLIER = 'supplier';

    public const FULFILLMENT_MIXED = 'mixed';

    public const PUBLISH_DRAFT = 'draft';

    public const PUBLISH_PUBLISHED = 'published';

    public const CALCULATOR_MODULE = 'module';

    public const CALCULATOR_DASHT = 'dasht';

    public const CALCULATOR_CLOUD = 'cloud';

    public const CALCULATOR_TYPES = [
        self::CALCULATOR_MODULE => 'ماشین‌حساب ماژولی (سپیدار)',
        self::CALCULATOR_DASHT => 'ماشین‌حساب دشت',
        self::CALCULATOR_CLOUD => 'ماشین‌حساب اشتراکی (سپیدار ابری)',
    ];

    protected $fillable = [
        'category_id',
        'type',
        'sku',
        'name',
        'menu_title',
        'show_in_menu',
        'slug',
        'short_description',
        'description',
        'specifications',
        'base_price',
        'price_type',
        'calculator_type',
        'is_active',
        'is_featured',
        'sort_order',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'show_in_menu' => 'boolean',
        'sort_order' => 'integer',
        'specifications' => 'array',
        'deleted_at' => 'datetime',
    ];

    public function menuLabel(): string
    {
        return $this->menu_title ?: $this->name;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasMany
    {
        return $this->hasMany(ProductImage::class)->where('is_primary', true);
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    public function attributes(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(ProductAttribute::class, 'product_attribute_values', 'product_id', 'attribute_id')
            ->withPivot('value')
            ->orderBy('product_attributes.sort_order');
    }

    public function packages(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(ProductPackage::class, 'package_items', 'product_id', 'package_id')
            ->withPivot(['quantity', 'is_required'])
            ->where('product_packages.is_active', true);
    }

    public function dependencyRulesAsSource(): HasMany
    {
        return $this->hasMany(ProductDependencyRule::class, 'source_product_id')->where('is_active', true);
    }

    public function dependencyRulesAsTarget(): HasMany
    {
        return $this->hasMany(ProductDependencyRule::class, 'target_product_id')->where('is_active', true);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class)->orderBy('effective_from', 'desc');
    }

    public function pricingPlans(): HasMany
    {
        return $this->hasMany(PricingPlan::class)
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function activePricingPlan(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(PricingPlan::class)
            ->where('is_active', true)
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(PricingQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    public function currentPrice(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ProductPrice::class)
            ->where('effective_from', '<=', today())
            ->where(function ($query) {
                $query->whereNull('effective_to')->orWhere('effective_to', '>=', today());
            })
            ->orderBy('effective_from', 'desc');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getTypeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function getFormattedBasePrice(): string
    {
        return GeneralHelper::formatEnglishNumber($this->base_price, 2);
    }
}
