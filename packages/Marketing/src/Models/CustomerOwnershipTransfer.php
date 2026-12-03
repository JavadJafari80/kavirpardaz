<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Packages\Customers\Models\Customer;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerOwnershipTransfer extends Model
{
    protected $fillable = [
        'customer_id',
        'from_marketer_user_id',
        'to_marketer_user_id',
        'changed_by',
        'reason',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function fromMarketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_marketer_user_id');
    }

    public function toMarketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_marketer_user_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
