<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoreBrand extends Model
{
    use SoftDeletes;

    protected $table = 'store_brands';

    protected $fillable = [
        'name', 'slug', 'logo_path', 'description', 'website',
        'is_active', 'meta_title', 'meta_description', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(StoreProduct::class, 'brand_id');
    }
}
