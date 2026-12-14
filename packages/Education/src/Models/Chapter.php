<?php

namespace Packages\Education\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Education\Contracts\Sellable;
use Packages\Education\Models\Concerns\HasSalePrice;

class Chapter extends Model implements Sellable
{
    use HasSalePrice, SoftDeletes;

    public const MODULE_VIDEOS = '__module_videos';

    protected $table = 'edu_chapters';

    protected $fillable = [
        'module_id', 'title', 'description',
        'price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'is_free', 'sale_enabled',
        'price_on_request', 'is_published', 'sort_order',
    ];

    protected $casts = [
        'module_id' => 'integer',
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

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class, 'chapter_id')->orderBy('sort_order')->orderBy('id');
    }

    public function educationType(): string
    {
        return 'chapter';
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
            && $this->module
            && $this->module->isPubliclyListed();
    }
}
