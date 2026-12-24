<?php

namespace Packages\Nfc\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NfcCardAction extends Model
{
    protected $fillable = [
        'nfc_card_id', 'action_key', 'label', 'icon', 'color', 'url',
        'is_enabled', 'is_custom', 'sort_order',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'is_custom' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(NfcCard::class, 'nfc_card_id');
    }
}
