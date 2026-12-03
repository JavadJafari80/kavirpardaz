<?php

namespace Packages\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoreCoupon extends Model
{
    use SoftDeletes;

    protected $table = 'store_coupons';

    protected $fillable = [
        'code', 'type', 'value', 'min_order_amount', 'max_discount_amount',
        'usage_limit', 'used_count', 'starts_at', 'ends_at', 'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'max_discount_amount' => 'decimal:2',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function isValidForAmount(string $subtotal): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }
        if ($this->min_order_amount !== null && bccomp($subtotal, (string) $this->min_order_amount, 2) < 0) {
            return false;
        }

        return true;
    }

    public function discountFor(string $subtotal): string
    {
        if ($this->type === 'fixed') {
            $amount = (string) $this->value;
        } else {
            $amount = bcmul($subtotal, bcdiv((string) $this->value, '100', 4), 2);
        }

        if ($this->max_discount_amount !== null && bccomp($amount, (string) $this->max_discount_amount, 2) > 0) {
            $amount = (string) $this->max_discount_amount;
        }

        if (bccomp($amount, $subtotal, 2) > 0) {
            $amount = $subtotal;
        }

        return $amount;
    }
}
