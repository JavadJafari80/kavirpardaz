<?php

namespace Packages\Pricing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-period unit price override of a pricing option (e.g. the extra-user
 * price differs between the 6-month and 12-month periods).
 */
class PricingOptionPrice extends Model
{
    protected $fillable = [
        'pricing_option_id',
        'pricing_period_id',
        'unit_price',
    ];

    protected $casts = [
        'pricing_option_id' => 'integer',
        'pricing_period_id' => 'integer',
        'unit_price' => 'decimal:2',
    ];

    public function option(): BelongsTo
    {
        return $this->belongsTo(PricingOption::class, 'pricing_option_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PricingPeriod::class, 'pricing_period_id');
    }
}
