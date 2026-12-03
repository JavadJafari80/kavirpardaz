<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreCoupon;
use Illuminate\Validation\ValidationException;

class StoreCouponService
{
    public function resolve(?string $code, string $subtotal): array
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return ['coupon' => null, 'discount' => '0.00'];
        }

        $coupon = StoreCoupon::query()->where('code', $code)->first();
        if (! $coupon || ! $coupon->isValidForAmount($subtotal)) {
            throw ValidationException::withMessages(['coupon' => 'کد تخفیف معتبر نیست.']);
        }

        return [
            'coupon' => $coupon,
            'discount' => $coupon->discountFor($subtotal),
        ];
    }

    public function incrementUsage(StoreCoupon $coupon): void
    {
        $coupon->increment('used_count');
    }
}
