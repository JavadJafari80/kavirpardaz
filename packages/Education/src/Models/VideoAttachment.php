<?php

namespace Packages\Education\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoAttachment extends Model
{
    protected $table = 'edu_video_attachments';

    protected $fillable = [
        'video_id', 'title', 'disk', 'path', 'original_name', 'mime', 'size_bytes',
    ];

    protected $casts = [
        'video_id' => 'integer',
        'size_bytes' => 'integer',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class, 'video_id');
    }
}
