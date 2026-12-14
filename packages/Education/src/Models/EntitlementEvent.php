<?php

namespace Packages\Education\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntitlementEvent extends Model
{
    protected $table = 'edu_entitlement_events';

    protected $fillable = [
        'entitlement_id', 'user_id', 'actor_id', 'action', 'source', 'source_order_id', 'reason', 'context',
    ];

    protected $casts = [
        'entitlement_id' => 'integer',
        'user_id' => 'integer',
        'actor_id' => 'integer',
        'source_order_id' => 'integer',
        'context' => 'array',
    ];

    public function entitlement(): BelongsTo
    {
        return $this->belongsTo(Entitlement::class, 'entitlement_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
