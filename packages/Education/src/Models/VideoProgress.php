<?php

namespace Packages\Education\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoProgress extends Model
{
    protected $table = 'edu_video_progress';

    protected $fillable = [
        'user_id', 'video_id', 'position_seconds', 'percent', 'completed_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'video_id' => 'integer',
        'position_seconds' => 'integer',
        'percent' => 'integer',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class, 'video_id');
    }
}
