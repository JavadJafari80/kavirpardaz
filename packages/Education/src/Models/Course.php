<?php

namespace Packages\Education\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Education\Contracts\Sellable;
use Packages\Education\Models\Concerns\HasSalePrice;

class Course extends Model implements Sellable
{
    use HasSalePrice, SoftDeletes;

    public const SOURCE_SEPIDAR = 'sepidar_pricing';

    public const SOURCE_DASHT = 'dasht_edition';

    public const SOURCE_MANUAL = 'manual';

    public const MODULE_SOURCES = [
        self::SOURCE_SEPIDAR => 'سپیدار — انتخاب از ماژول‌های واقعی نرم‌افزار',
        self::SOURCE_DASHT => 'دشت — انتخاب نسخه نرم‌افزار',
        self::SOURCE_MANUAL => 'ورود دستی ماژول (سپیدار ابری و راهکاران)',
    ];

    public const MODULE_SOURCE_SHORT = [
        self::SOURCE_SEPIDAR => 'ماژول‌های سپیدار',
        self::SOURCE_DASHT => 'نسخه‌های دشت',
        self::SOURCE_MANUAL => 'ماژول دستی',
    ];

    protected $table = 'edu_courses';

    protected $fillable = [
        'category_id', 'title', 'slug', 'module_source', 'excerpt', 'description', 'cover_path', 'banner_path',
        'instructor_name', 'level', 'intro_video_id', 'duration_seconds', 'module_count', 'chapter_count', 'video_count',
        'price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'discount_percent', 'is_free', 'sale_enabled',
        'price_on_request', 'is_published', 'is_featured', 'sort_order', 'seo_title', 'seo_description',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'intro_video_id' => 'integer',
        'duration_seconds' => 'integer',
        'module_count' => 'integer',
        'chapter_count' => 'integer',
        'video_count' => 'integer',
        'is_featured' => 'boolean',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'sale_starts_at' => 'datetime',
        'sale_ends_at' => 'datetime',
        'discount_percent' => 'decimal:2',
        'is_free' => 'boolean',
        'sale_enabled' => 'boolean',
        'price_on_request' => 'boolean',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function introVideo(): BelongsTo
    {
        return $this->belongsTo(Video::class, 'intro_video_id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class, 'course_id')->orderBy('sort_order')->orderBy('id');
    }

    public function moduleSourceLabel(): string
    {
        return self::MODULE_SOURCES[$this->module_source] ?? (string) $this->module_source;
    }

    public function moduleSourceShort(): string
    {
        return self::MODULE_SOURCE_SHORT[$this->module_source] ?? (string) $this->module_source;
    }

    public function educationType(): string
    {
        return 'course';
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

    public function coverUrl(): ?string
    {
        return $this->publicUrl($this->cover_path);
    }

    public function bannerUrl(): ?string
    {
        return $this->publicUrl($this->banner_path ?: $this->cover_path);
    }

    public function levelLabel(): string
    {
        return config('education.levels.'.$this->level, $this->level);
    }

    private function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk(config('education.storage.public_disk', 'public'))->url($path);
    }
}
