<?php

namespace Packages\Catalog\Models;

use Packages\Customers\Models\Lead;
use Packages\Pricing\Models\PricingPlan;
use Packages\Pricing\Models\PricingQuestion;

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

    public const PRICE_TYPES = [
        self::PRICE_FIXED => 'قیمت ثابت',
        self::PRICE_FROM => 'شروع از',
        self::PRICE_INQUIRY => 'فقط استعلام / مشاوره',
    ];

    public const FULFILLMENT_COMPANY = 'company_stock';

    public const FULFILLMENT_SUPPLIER = 'supplier';

    public const FULFILLMENT_MIXED = 'mixed';

    public const PUBLISH_DRAFT = 'draft';

    public const PUBLISH_PUBLISHED = 'published';

    public const PUBLISH_STATUSES = [
        self::PUBLISH_DRAFT => 'پیش‌نویس',
        self::PUBLISH_PUBLISHED => 'منتشرشده',
    ];

    public const CALCULATOR_MODULE = 'module';

    public const CALCULATOR_DASHT = 'dasht';

    public const CALCULATOR_CLOUD = 'cloud';

    /** صفحات معرفی بدون ماشین‌حساب قیمت (مثل راهکاران) */
    public const CALCULATOR_INQUIRY = 'inquiry';

    /** خرید مستقیم با قیمت ثابت؛ بدون ماژول و بدون ماشین‌حساب */
    public const CALCULATOR_FIXED = 'fixed';

    public const CALCULATOR_TYPES = [
        self::CALCULATOR_MODULE => 'ماشین‌حساب ماژولی (سپیدار)',
        self::CALCULATOR_DASHT => 'ماشین‌حساب دشت',
        self::CALCULATOR_CLOUD => 'ماشین‌حساب اشتراکی (سپیدار ابری)',
        self::CALCULATOR_INQUIRY => 'صفحه معرفی / درخواست مشاوره (بدون قیمت‌گذاری آنلاین)',
        self::CALCULATOR_FIXED => 'خرید مستقیم (قیمت ثابت، بدون ماشین‌حساب)',
    ];

    public const LANDING_ROUTES = [
        'rahkaran-cloud' => 'products.rahkaran.cloud',
        // rahkaran-on-premise عمداً حذف شده؛ نمایندگی On-Premise نداریم و در سایت عمومی نباید لینک شود.
    ];

    protected $fillable = [
        'category_id',
        'type',
        'sku',
        'name',
        'name_en',
        'menu_title',
        'show_in_menu',
        'slug',
        'short_description',
        'description',
        'specifications',
        'base_price',
        'price_type',
        'tax_rate_id',
        'calculator_type',
        'education_subject_type',
        'education_subject_id',
        'is_active',
        'publish_status',
        'is_featured',
        'sort_order',
        'meta_title',
        'meta_description',
        'cta_label',
        'contact_phone',
        'hero_image',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'tax_rate_id' => 'integer',
        'education_subject_id' => 'integer',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'show_in_menu' => 'boolean',
        'sort_order' => 'integer',
        'specifications' => 'array',
        'deleted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => app(\Packages\Catalog\Services\SoftwareHubService::class)->forgetCache());
        static::deleted(fn () => app(\Packages\Catalog\Services\SoftwareHubService::class)->forgetCache());
        static::restored(fn () => app(\Packages\Catalog\Services\SoftwareHubService::class)->forgetCache());
    }

    public function menuLabel(): string
    {
        return $this->menu_title ?: $this->name;
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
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

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('publish_status', self::PUBLISH_PUBLISHED);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function rahkaranLanding(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\Content\RahkaranLanding::class);
    }

    public function isPublished(): bool
    {
        return $this->is_active && $this->publish_status === self::PUBLISH_PUBLISHED;
    }

    public function getTypeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function getPriceTypeLabel(): string
    {
        return self::PRICE_TYPES[$this->price_type] ?? $this->price_type;
    }

    public function getCalculatorTypeLabel(): string
    {
        return self::CALCULATOR_TYPES[$this->calculator_type] ?? ($this->calculator_type ?: '—');
    }

    public function getPublishStatusLabel(): string
    {
        if (! $this->is_active) {
            return 'غیرفعال';
        }

        return self::PUBLISH_STATUSES[$this->publish_status] ?? $this->publish_status;
    }

    public function heroImageUrl(?string $fallback = null): ?string
    {
        if ($this->hero_image) {
            if (str_starts_with($this->hero_image, 'http://') || str_starts_with($this->hero_image, 'https://') || str_starts_with($this->hero_image, '/')) {
                return $this->hero_image;
            }

            // Repo-shipped public assets (e.g. img/products/dasht/...)
            if (str_starts_with($this->hero_image, 'img/')) {
                return asset($this->hero_image);
            }

            return asset('storage/'.$this->hero_image);
        }

        return $fallback;
    }

    public function getFormattedBasePrice(): string
    {
        return GeneralHelper::formatEnglishNumber($this->base_price, 2);
    }

    public function isInquiryOnly(): bool
    {
        return $this->calculator_type === self::CALCULATOR_INQUIRY
            || $this->price_type === self::PRICE_INQUIRY;
    }

    public function isFixedPrice(): bool
    {
        return $this->calculator_type === self::CALCULATOR_FIXED;
    }

    /**
     * Public landing URL: inquiry products go to intro pages; others to the calculator.
     */
    public function publicUrl(): string
    {
        $routeName = self::LANDING_ROUTES[$this->slug] ?? null;

        if ($routeName && \Illuminate\Support\Facades\Route::has($routeName)) {
            return route($routeName);
        }

        if ($this->isFixedPrice()) {
            return route('products.show', ['slug' => $this->slug]);
        }

        if ($this->isInquiryOnly()) {
            return route('consultation.booking');
        }

        if ($this->activePricingPlan) {
            return route('products.price', ['slug' => $this->slug]);
        }

        return route('home');
    }
}
