<?php

namespace Packages\Education\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Education\Contracts\Sellable;
use Packages\Education\Models\Concerns\HasSalePrice;

class Module extends Model implements Sellable
{
    use HasSalePrice, SoftDeletes;

    protected $table = 'edu_modules';

    protected $fillable = [
        'course_id', 'catalog_product_id', 'title', 'slug', 'description', 'image_path',
        'price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'is_free', 'sale_enabled',
        'price_on_request', 'is_published', 'sort_order',
    ];

    protected $casts = [
        'course_id' => 'integer',
        'catalog_product_id' => 'integer',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'sale_starts_at' => 'datetime',
        'sale_ends_at' => 'datetime',
        'is_free' => 'boolean',
        'sale_enabled' => 'boolean',
        'price_on_request' => 'boolean',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function catalogProduct(): BelongsTo
    {
        return $this->belongsTo(\Packages\Catalog\Models\Product::class, 'catalog_product_id');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class, 'module_id')->orderBy('sort_order')->orderBy('id');
    }

    public function softwareMappings(): HasMany
    {
        return $this->hasMany(SoftwareMapping::class, 'module_id');
    }

    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class, 'edu_bundle_module', 'module_id', 'bundle_id');
    }

    public function educationType(): string
    {
        return 'module';
    }

    public function educationId(): int
    {
        return (int) $this->id;
    }

    public function educationTitle(): string
    {
        return (string) $this->title;
    }

    public function isPubliclyListed(): bool
    {
        return $this->is_published
            && ! $this->trashed()
            && $this->course
            && $this->course->isPubliclyListed();
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk(config('education.storage.public_disk', 'public'))->url($this->image_path);
    }
}
