<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketerApplicationNote extends Model
{
    public const TYPE_NOTE = 'note';

    public const TYPE_CALL = 'call';

    public const TYPE_STATUS_CHANGE = 'status_change';

    protected $fillable = [
        'marketer_profile_id',
        'created_by',
        'type',
        'body',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(MarketerProfile::class, 'marketer_profile_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
