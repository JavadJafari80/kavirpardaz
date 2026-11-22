<?php

namespace App\Models\Hardware;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HwProductReview extends Model
{
    protected $table = 'hw_product_reviews';

    protected $fillable = [
        'product_id', 'user_id', 'author_name', 'rating', 'title', 'body', 'status',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(HwProduct::class, 'product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
