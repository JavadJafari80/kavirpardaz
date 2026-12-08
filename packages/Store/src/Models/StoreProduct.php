<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class StoreProduct extends Model
{
    use SoftDeletes;

    public const PUBLISH_DRAFT = 'draft';

    public const PUBLISH_PUBLISHED = 'published';

    public const PUBLISH_DISABLED = 'disabled';

    public const STOCK_IN = 'in_stock';

    public const STOCK_OUT = 'out_of_stock';

    public const STOCK_BACKORDER = 'on_backorder';

    public const TYPE_SIMPLE = 'simple';

    public const TYPE_VARIABLE = 'variable';

    protected $table = 'store_products';

    protected $fillable = [
        'brand_id', 'name', 'slug', 'sku', 'barcode',
        'short_description', 'description',
        'regular_price', 'sale_price', 'sale_starts_at', 'sale_ends_at',
        'manage_stock', 'stock_qty', 'stock_status', 'allow_backorder', 'low_stock_threshold',
        'publish_status', 'show_in_shop', 'is_featured', 'product_type',
        'meta_title', 'meta_description', 'og_image_path', 'canonical_url',
        'sort_order', 'sales_count',
    ];

    protected $casts = [
        'regular_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'sale_starts_at' => 'datetime',
        'sale_ends_at' => 'datetime',
        'manage_stock' => 'boolean',
        'stock_qty' => 'integer',
        'allow_backorder' => 'boolean',
        'low_stock_threshold' => 'integer',
        'show_in_shop' => 'boolean',
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
        'sales_count' => 'integer',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(StoreBrand::class, 'brand_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(StoreCategory::class, 'store_category_product', 'product_id', 'category_id')
            ->withPivot('is_primary');
    }

    public function images(): HasMany
    {
        return $this->hasMany(StoreProductImage::class, 'product_id')->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(StoreProductImage::class, 'product_id')->where('is_primary', true);
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(StoreProductAttributeValue::class, 'product_id')->orderBy('sort_order');
    }

    public function variations(): HasMany
    {
        return $this->hasMany(StoreProductVariation::class, 'product_id')->orderBy('sort_order');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(StoreInventoryStock::class, 'product_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(StoreProductReview::class, 'product_id');
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('status', 'approved')->latest();
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'store_product_relations', 'product_id', 'related_product_id')
            ->withPivot('relation_type', 'sort_order')
            ->wherePivot('relation_type', 'related');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('publish_status', self::PUBLISH_PUBLISHED)
            ->where('show_in_shop', true);
    }

    public function scopeShopVisible(Builder $query): Builder
    {
        return $query->published();
    }

    public function saleIsActive(?Carbon $at = null): bool
    {
        if ($this->sale_price === null) {
            return false;
        }

        $at ??= now();

        if ($this->sale_starts_at && $at->lt($this->sale_starts_at)) {
            return false;
        }

        if ($this->sale_ends_at && $at->gt($this->sale_ends_at)) {
            return false;
        }

        return true;
    }

    public function effectiveUnitPrice(?Carbon $at = null): string
    {
        if ($this->saleIsActive($at)) {
            return (string) $this->sale_price;
        }

        return (string) $this->regular_price;
    }

    /**
     * وقتی قیمت عددی معتبر در ویترین وجود ندارد (مثل «تماس بگیرید» در سایت مرجع).
     */
    public function requiresPriceInquiry(?Carbon $at = null): bool
    {
        if ($this->saleIsActive($at)) {
            return (float) $this->sale_price <= 0;
        }

        return (float) $this->regular_price <= 0;
    }

    public function priceInquiryUrl(): string
    {
        return route('contact', [
            'service_type' => 'quote',
            'subject' => 'استعلام قیمت: '.$this->name,
        ]);
    }

    public function discountPercent(?Carbon $at = null): ?int
    {
        if (! $this->saleIsActive($at)) {
            return null;
        }

        $regular = (float) $this->regular_price;
        if ($regular <= 0) {
            return null;
        }

        return (int) round((($regular - (float) $this->sale_price) / $regular) * 100);
    }

    public function isPurchasable(): bool
    {
        if ($this->publish_status !== self::PUBLISH_PUBLISHED || ! $this->show_in_shop) {
            return false;
        }

        // قیمت صفر / استعلام‌قیمت → قابل افزودن به سبد نیست
        if ($this->requiresPriceInquiry()) {
            return false;
        }

        if (! $this->manage_stock) {
            return $this->stock_status !== self::STOCK_OUT;
        }

        if ($this->stock_qty > 0) {
            return true;
        }

        return $this->allow_backorder || $this->stock_status === self::STOCK_BACKORDER;
    }

    public function sellableQty(): int
    {
        if (! $this->manage_stock) {
            return 999999;
        }

        $reserved = (int) $this->stocks()->sum('quantity_reserved');
        $onHand = (int) $this->stocks()->sum('quantity_on_hand');
        if ($onHand === 0 && $this->stock_qty > 0) {
            return max(0, (int) $this->stock_qty);
        }

        return max(0, $onHand - $reserved);
    }
}
