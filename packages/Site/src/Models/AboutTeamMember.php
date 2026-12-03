<?php

namespace Packages\Site\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AboutTeamMember extends Model
{
    protected $fillable = [
        'parent_id', 'name', 'role_title', 'department', 'bio', 'photo_path',
        'email', 'phone', 'linkedin_url', 'telegram_url', 'instagram_url',
        'level', 'sort_order', 'is_active', 'show_in_chart',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_in_chart' => 'boolean',
        'level' => 'integer',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('level')->orderBy('sort_order')->orderBy('id');
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return asset('storage/'.ltrim($this->photo_path, '/'));
    }
}
