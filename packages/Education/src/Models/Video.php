<?php

namespace Packages\Education\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Education\Contracts\Sellable;
use Packages\Education\Models\Concerns\HasSalePrice;

class Video extends Model implements Sellable
{
    use HasSalePrice, SoftDeletes;

    protected $table = 'edu_videos';

    protected $fillable = [
        'chapter_id', 'title', 'slug', 'description', 'cover_path', 'duration_seconds',
        'provider', 'external_provider', 'external_url', 'playback_type',
        'price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'is_free', 'sale_enabled',
        'price_on_request', 'allow_download', 'is_published', 'sort_order', 'seo_title', 'seo_description',
    ];

    protected $casts = [
        'chapter_id' => 'integer',
        'duration_seconds' => 'integer',
        'allow_download' => 'boolean',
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

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class, 'chapter_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(VideoFile::class, 'video_id');
    }

    public function currentFile(): ?VideoFile
    {
        return $this->files()->where('is_current', true)->latest('id')->first();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(VideoAttachment::class, 'video_id');
    }

    public function educationType(): string
    {
        return 'video';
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
            && $this->chapter
            && $this->chapter->isPubliclyListed();
    }

    public function coverUrl(): ?string
    {
        if (! $this->cover_path) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk(config('education.storage.public_disk', 'public'))->url($this->cover_path);
    }

    public function durationLabel(): string
    {
        $seconds = (int) $this->duration_seconds;
        $minutes = intdiv($seconds, 60);
        $remain = $seconds % 60;

        return sprintf('%02d:%02d', $minutes, $remain);
    }
}
