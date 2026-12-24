<?php

namespace Packages\Nfc\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NfcCardVisit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'nfc_card_id', 'source', 'ip_hash', 'user_agent', 'visited_at',
    ];

    protected $casts = [
        'visited_at' => 'datetime',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(NfcCard::class, 'nfc_card_id');
    }
}
