<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoftwareDocumentTemplateRevision extends Model
{
    protected $fillable = [
        'template_id',
        'type',
        'version',
        'settings',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'version' => 'integer',
        'settings' => 'array',
        'published_at' => 'datetime',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(SoftwareDocumentTemplate::class, 'template_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
