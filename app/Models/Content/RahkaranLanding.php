<?php

namespace App\Models\Content;

use Packages\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RahkaranLanding extends Model
{
    protected $table = 'rahkaran_page_contents';

    protected $fillable = [
        'product_id',
        'variant',
        'content',
    ];

    protected $casts = [
        'content' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
