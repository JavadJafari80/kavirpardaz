<?php

namespace Packages\Education\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WatchHistory extends Model
{
    protected $table = 'edu_watch_history';

    protected $fillable = ['user_id', 'video_id', 'position_seconds'];

    protected $casts = [
        'user_id' => 'integer',
        'video_id' => 'integer',
        'position_seconds' => 'integer',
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
