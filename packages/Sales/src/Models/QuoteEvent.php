<?php

namespace Packages\Sales\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteEvent extends Model
{
    protected $fillable = [
        'quote_id',
        'user_id',
        'event',
        'message',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
