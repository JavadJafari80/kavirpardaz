<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = [
        'user_id',
        'available_balance',
        'held_balance',
    ];

    protected $casts = [
        'available_balance' => 'decimal:2',
        'held_balance' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class)->orderByDesc('id');
    }

    public function holds(): HasMany
    {
        return $this->hasMany(WalletHold::class);
    }

    public function totalBalance(): string
    {
        return bcadd((string) $this->available_balance, (string) $this->held_balance, 2);
    }
}
