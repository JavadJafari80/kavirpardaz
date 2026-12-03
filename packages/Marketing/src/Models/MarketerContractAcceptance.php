<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketerContractAcceptance extends Model
{
    protected $fillable = [
        'marketer_contract_id',
        'marketer_user_id',
        'contract_type',
        'contract_number',
        'template_version',
        'body_hash',
        'company_snapshot',
        'marketer_snapshot',
        'rates_snapshot',
        'body_html',
        'status',
        'ip_address',
        'user_agent',
        'accepted_at',
    ];

    protected $casts = [
        'company_snapshot' => 'array',
        'marketer_snapshot' => 'array',
        'rates_snapshot' => 'array',
        'accepted_at' => 'datetime',
        'template_version' => 'integer',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(MarketerContract::class, 'marketer_contract_id');
    }

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }
}
