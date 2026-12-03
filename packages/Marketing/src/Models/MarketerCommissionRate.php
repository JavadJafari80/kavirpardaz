<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Packages\Catalog\Models\Product;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketerCommissionRate extends Model
{
    public const COOPERATION_AGREED = 'agreed';

    public const COOPERATION_EXCLUDED = 'excluded';

    public const COOPERATION_UNSET = 'unset';

    protected $fillable = [
        'marketer_user_id',
        'product_id',
        'rate_percent',
        'cooperation_status',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'rate_percent' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function cooperationLabel(): string
    {
        return match ($this->cooperation_status) {
            self::COOPERATION_AGREED => 'دارای نرخ توافق‌شده',
            self::COOPERATION_EXCLUDED => 'عدم همکاری در این محصول',
            default => 'نامشخص',
        };
    }

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
