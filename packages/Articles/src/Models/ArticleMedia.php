<?php

namespace Packages\Articles\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleMedia extends Model
{
    protected $table = 'article_media';

    protected $fillable = [
        'user_id',
        'path',
        'disk',
        'original_name',
        'mime',
        'size',
        'alt',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function url(): string
    {
        return asset('storage/'.ltrim($this->path, '/'));
    }
}
