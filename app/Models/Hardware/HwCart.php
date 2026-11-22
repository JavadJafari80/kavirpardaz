<?php

namespace App\Models\Hardware;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HwCart extends Model
{
    protected $table = 'hw_carts';

    protected $fillable = [
        'user_id', 'guest_token', 'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(HwCartItem::class, 'cart_id');
    }
}
