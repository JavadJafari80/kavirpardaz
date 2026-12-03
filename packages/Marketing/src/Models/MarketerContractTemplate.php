<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketerContractTemplate extends Model
{
    public const TYPE_GENERAL = 'general';

    public const TYPE_SETTLEMENT = 'settlement_terms';

    protected $fillable = [
        'type',
        'version',
        'title',
        'body_html',
        'is_active',
        'created_by',
        'published_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'published_at' => 'datetime',
        'version' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(MarketerContract::class, 'template_id');
    }
}
