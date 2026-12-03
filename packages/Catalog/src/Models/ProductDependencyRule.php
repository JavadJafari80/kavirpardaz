<?php

namespace Packages\Catalog\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductDependencyRule extends Model
{
    use HasFactory;

    public const REL_REQUIRES = 'requires';

    public const REL_EXCLUDES = 'excludes';

    public const REL_REQUIRES_PACKAGE = 'requires_package';

    public const REL_MIN_QUANTITY = 'min_quantity';

    public const REL_MAX_QUANTITY = 'max_quantity';

    public const REL_MUTUALLY_EXCLUSIVE = 'mutually_exclusive';

    public const RELATION_TYPES = [
        self::REL_REQUIRES => 'نیاز دارد به',
        self::REL_EXCLUDES => 'ناهماهنگ است با',
        self::REL_REQUIRES_PACKAGE => 'نیاز دارد به بسته',
        self::REL_MIN_QUANTITY => 'حداقل تعداد',
        self::REL_MAX_QUANTITY => 'حداکثر تعداد',
        self::REL_MUTUALLY_EXCLUSIVE => 'هم‌زمان با قابل انتخاب نیست',
    ];

    protected $fillable = [
        'source_product_id',
        'relation_type',
        'target_product_id',
        'target_package_id',
        'min_quantity',
        'max_quantity',
        'description',
        'is_active',
    ];

    protected $casts = [
        'min_quantity' => 'integer',
        'max_quantity' => 'integer',
        'is_active' => 'boolean',
    ];

    public function sourceProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'source_product_id');
    }

    public function targetProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'target_product_id');
    }

    public function targetPackage(): BelongsTo
    {
        return $this->belongsTo(ProductPackage::class, 'target_package_id');
    }

    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_active', true);
    }

    public function getRelationLabel(): string
    {
        return self::RELATION_TYPES[$this->relation_type] ?? $this->relation_type;
    }
}
