<?php

namespace App\Services\Hardware;

use App\Models\Hardware\HwCoupon;
use Illuminate\Validation\ValidationException;

class HardwareCouponService
{
    public function resolve(?string $code, string $subtotal): array
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return ['coupon' => null, 'discount' => '0.00'];
        }

        $coupon = HwCoupon::query()->where('code', $code)->first();
        if (! $coupon || ! $coupon->isValidForAmount($subtotal)) {
            throw ValidationException::withMessages(['coupon' => 'کد تخفیف معتبر نیست.']);
        }

        return [
            'coupon' => $coupon,
            'discount' => $coupon->discountFor($subtotal),
        ];
    }

    public function incrementUsage(HwCoupon $coupon): void
    {
        $coupon->increment('used_count');
    }
}
