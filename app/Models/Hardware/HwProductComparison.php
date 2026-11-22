<?php

namespace App\Models\Hardware;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HwProductComparison extends Model
{
    protected $table = 'hw_product_comparisons';

    protected $fillable = ['user_id', 'guest_token', 'product_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(HwProduct::class, 'product_id');
    }
}
