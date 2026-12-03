<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Packages\Catalog\Models\Product;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductCommissionRate extends Model
{
    protected $fillable = [
        'product_id',
        'rate_percent',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'rate_percent' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
