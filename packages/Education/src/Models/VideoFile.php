<?php

namespace Packages\Education\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoFile extends Model
{
    protected $table = 'edu_video_files';

    protected $fillable = [
        'video_id', 'disk', 'path', 'original_name', 'mime', 'size_bytes', 'duration_seconds', 'status', 'is_current',
    ];

    protected $casts = [
        'video_id' => 'integer',
        'size_bytes' => 'integer',
        'duration_seconds' => 'integer',
        'is_current' => 'boolean',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class, 'video_id');
    }
}
