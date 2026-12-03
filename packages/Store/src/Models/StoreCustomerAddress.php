<?php

namespace Packages\Store\Models;

use Packages\Store\Models\StoreCustomer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreCustomerAddress extends Model
{
    protected $table = 'store_customer_addresses';

    protected $fillable = [
        'user_id', 'store_customer_id', 'title', 'full_name', 'mobile',
        'province', 'city', 'postal_code', 'address_line', 'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(StoreCustomer::class, 'store_customer_id');
    }
}
