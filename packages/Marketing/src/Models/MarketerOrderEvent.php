<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketerOrderEvent extends Model
{
    protected $fillable = [
        'marketer_order_id',
        'from_status',
        'to_status',
        'actor_user_id',
        'note',
        'snapshot',
    ];

    protected $casts = [
        'snapshot' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MarketerOrder::class, 'marketer_order_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
