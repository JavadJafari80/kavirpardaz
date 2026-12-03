<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreWarehouse extends Model
{
    protected $table = 'store_warehouses';

    protected $fillable = [
        'code', 'name', 'is_default', 'is_active', 'address',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'address' => 'array',
    ];

    public function stocks(): HasMany
    {
        return $this->hasMany(StoreInventoryStock::class, 'warehouse_id');
    }

    public static function defaultWarehouse(): self
    {
        $warehouse = self::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('id')->first();

        if ($warehouse) {
            return $warehouse;
        }

        return self::create([
            'code' => 'MAIN',
            'name' => 'انبار اصلی',
            'is_default' => true,
            'is_active' => true,
        ]);
    }
}
