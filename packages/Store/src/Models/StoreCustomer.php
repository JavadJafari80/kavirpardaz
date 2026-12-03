<?php

namespace Packages\Store\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoreCustomer extends Model
{
    use SoftDeletes;

    protected $table = 'store_customers';

    protected $fillable = [
        'user_id', 'full_name', 'mobile', 'email', 'company', 'national_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(StoreOrder::class, 'store_customer_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(StoreCustomerAddress::class, 'store_customer_id');
    }
}
