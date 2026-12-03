<?php

namespace Packages\Catalog\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'path',
        'alt',
        'sort_order',
        'is_primary',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_primary' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getUrl(): ?string
    {
        if (empty($this->path)) {
            return null;
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($this->path)) {
            return \Illuminate\Support\Facades\Storage::url($this->path);
        }

        if (str_starts_with($this->path, 'http')) {
            return $this->path;
        }

        return asset($this->path);
    }
}
