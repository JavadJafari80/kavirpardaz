<?php

namespace Packages\Education\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Education\Contracts\Sellable;
use Packages\Education\Models\Concerns\HasSalePrice;

class Bundle extends Model implements Sellable
{
    use HasSalePrice, SoftDeletes;

    protected $table = 'edu_bundles';

    protected $fillable = [
        'title', 'slug', 'description',
        'price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'is_free', 'sale_enabled',
        'price_on_request', 'is_published', 'sort_order',
    ];

    protected $casts = [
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

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'edu_bundle_module', 'bundle_id', 'module_id');
    }

    public function educationType(): string
    {
        return 'bundle';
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
        return $this->is_published && ! $this->trashed();
    }
}
