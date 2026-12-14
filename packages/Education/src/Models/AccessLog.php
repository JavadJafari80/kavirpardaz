<?php

namespace Packages\Education\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessLog extends Model
{
    protected $table = 'edu_access_logs';

    protected $fillable = ['user_id', 'video_id', 'action', 'ip', 'allowed'];

    protected $casts = [
        'user_id' => 'integer',
        'video_id' => 'integer',
        'allowed' => 'boolean',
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
