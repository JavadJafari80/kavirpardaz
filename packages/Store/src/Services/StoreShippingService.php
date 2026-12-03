<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreShippingMethod;

class StoreShippingService
{
    public function quote(?int $methodId, string $subtotal = '0.00', float $weightKg = 1.0): string
    {
        if (! $methodId) {
            return '0.00';
        }

        $method = StoreShippingMethod::query()->whereKey($methodId)->where('is_active', true)->first();
        if (! $method || $method->type === 'pickup') {
            return '0.00';
        }

        $kg = max(1, (int) ceil($weightKg));

        return bcadd((string) $method->base_price, bcmul((string) $method->price_per_kg, (string) $kg, 2), 2);
    }
}
