<?php

namespace Packages\Articles\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_SCHEDULED = 'scheduled';

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'excerpt',
        'body',
        'featured_image',
        'status',
        'published_at',
        'meta_title',
        'meta_description',
        'canonical_url',
        'show_on_home',
        'is_featured',
        'views_count',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'show_on_home' => 'boolean',
        'is_featured' => 'boolean',
        'views_count' => 'integer',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ArticleTag::class, 'article_tag', 'article_id', 'article_tag_id');
    }

    public function featuredImageUrl(): ?string
    {
        if (! $this->featured_image) {
            return null;
        }

        // asset() follows the current request host (unlike Storage::url which uses APP_URL).
        return asset('storage/'.ltrim($this->featured_image, '/'));
    }

    public function isPubliclyVisible(): bool
    {
        if ($this->status === self::STATUS_DRAFT) {
            return false;
        }

        if ($this->status === self::STATUS_PUBLISHED) {
            return $this->published_at === null || $this->published_at->lte(now());
        }

        if ($this->status === self::STATUS_SCHEDULED) {
            return $this->published_at !== null && $this->published_at->lte(now());
        }

        return false;
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $q) use ($now) {
            $q->where(function (Builder $published) use ($now) {
                $published->where('status', self::STATUS_PUBLISHED)
                    ->where(function (Builder $at) use ($now) {
                        $at->whereNull('published_at')->orWhere('published_at', '<=', $now);
                    });
            })->orWhere(function (Builder $scheduled) use ($now) {
                $scheduled->where('status', self::STATUS_SCHEDULED)
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', $now);
            });
        });
    }

    public function scopeForHomepage(Builder $query): Builder
    {
        return $query->publiclyVisible()
            ->where('show_on_home', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'منتشرشده',
            self::STATUS_SCHEDULED => 'زمان‌بندی‌شده',
            default => 'پیش‌نویس',
        };
    }

}
