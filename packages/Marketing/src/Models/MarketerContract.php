<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MarketerContract extends Model
{
    public const TYPE_GENERAL = 'general';

    public const TYPE_FINAL = 'final';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_SUPERSEDED = 'superseded';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'marketer_user_id',
        'marketer_profile_id',
        'type',
        'contract_number',
        'template_id',
        'template_version',
        'status',
        'company_snapshot',
        'marketer_snapshot',
        'rates_snapshot',
        'body_html',
        'body_hash',
        'pdf_path',
        'issued_by',
        'issued_at',
        'accepted_at',
    ];

    protected $casts = [
        'company_snapshot' => 'array',
        'marketer_snapshot' => 'array',
        'rates_snapshot' => 'array',
        'issued_at' => 'datetime',
        'accepted_at' => 'datetime',
        'template_version' => 'integer',
    ];

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(MarketerProfile::class, 'marketer_profile_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MarketerContractTemplate::class, 'template_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(MarketerContractAcceptance::class);
    }

    public function acceptance(): HasOne
    {
        return $this->hasOne(MarketerContractAcceptance::class);
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_GENERAL => 'قرارداد عمومی',
            self::TYPE_FINAL => 'قرارداد نهایی',
            default => $this->type,
        };
    }
}
