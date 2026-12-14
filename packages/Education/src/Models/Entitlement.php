<?php

namespace Packages\Education\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Packages\Education\Support\EducationSource;
use Packages\Sales\Models\Order;

class Entitlement extends Model
{
    protected $table = 'edu_entitlements';

    protected $fillable = [
        'user_id', 'subject_type', 'subject_id', 'source', 'source_order_id', 'source_key',
        'can_stream', 'can_download', 'starts_at', 'ends_at', 'revoked_at', 'revoke_reason',
        'granted_by', 'notes', 'metadata',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'subject_id' => 'integer',
        'source_order_id' => 'integer',
        'can_stream' => 'boolean',
        'can_download' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'revoked_at' => 'datetime',
        'granted_by' => 'integer',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'source_order_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(EntitlementEvent::class, 'entitlement_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query
            ->whereNull('revoked_at')
            ->where(function (Builder $query) use ($now) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function isActive(): bool
    {
        if ($this->revoked_at) {
            return false;
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }

    public function sourceLabel(): string
    {
        return EducationSource::label((string) $this->source);
    }
}
