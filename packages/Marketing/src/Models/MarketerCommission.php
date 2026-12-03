<?php

namespace Packages\Marketing\Models;
use App\Models\User;
use App\Models\WalletTransaction;

use Packages\Catalog\Models\Product;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketerCommission extends Model
{
    public const STATUS_CREDITED = 'credited';

    public const STATUS_REVERSED = 'reversed';

    public const RATE_SOURCE_PRODUCT = 'product';

    public const RATE_SOURCE_MARKETER = 'marketer';

    protected $fillable = [
        'marketer_order_id',
        'marketer_user_id',
        'product_id',
        'sale_amount',
        'rate_percent',
        'rate_source',
        'commission_amount',
        'status',
        'wallet_transaction_id',
        'snapshot',
    ];

    protected $casts = [
        'sale_amount' => 'decimal:2',
        'rate_percent' => 'decimal:4',
        'commission_amount' => 'decimal:2',
        'snapshot' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MarketerOrder::class, 'marketer_order_id');
    }

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}
