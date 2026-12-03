<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoreAttribute extends Model
{
    use SoftDeletes;

    public const TYPE_SELECT = 'select';

    public const TYPE_MULTI_SELECT = 'multi_select';

    public const TYPE_TEXT = 'text';

    public const TYPE_NUMBER = 'number';

    public const TYPE_BOOLEAN = 'boolean';

    public const TYPES = [
        self::TYPE_SELECT => 'انتخابی',
        self::TYPE_MULTI_SELECT => 'چندانتخابی',
        self::TYPE_TEXT => 'متنی',
        self::TYPE_NUMBER => 'عددی',
        self::TYPE_BOOLEAN => 'بله/خیر',
    ];

    protected $table = 'store_attributes';

    protected $fillable = [
        'name', 'slug', 'description', 'type', 'is_active',
        'is_filterable', 'show_on_product', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_filterable' => 'boolean',
        'show_on_product' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function values(): HasMany
    {
        return $this->hasMany(StoreAttributeValue::class, 'attribute_id')->orderBy('sort_order');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(StoreCategory::class, 'store_attribute_category', 'attribute_id', 'category_id');
    }
}
