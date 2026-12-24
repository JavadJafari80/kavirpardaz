<?php

namespace Packages\Nfc\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NfcCardTemplate extends Model
{
    protected $fillable = [
        'slug', 'name', 'name_en', 'design', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'design' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function cards(): HasMany
    {
        return $this->hasMany(NfcCard::class, 'template_id');
    }
}
