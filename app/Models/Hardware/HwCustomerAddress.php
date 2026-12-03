<?php

namespace App\Models\Hardware;

use Packages\Customers\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HwCustomerAddress extends Model
{
    protected $table = 'hw_customer_addresses';

    protected $fillable = [
        'user_id', 'customer_id', 'title', 'full_name', 'mobile',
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
        return $this->belongsTo(Customer::class);
    }
}
