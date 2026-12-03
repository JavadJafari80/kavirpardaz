<?php

namespace Packages\Marketing\Services;

use Packages\Marketing\Models\MarketerCommission;
use Packages\Marketing\Models\MarketerCommissionRate;
use Packages\Catalog\Models\Product;
use Packages\Marketing\Models\ProductCommissionRate;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Validation\ValidationException;

class CommissionRateService
{
    public function setProductRate(Product $product, string $ratePercent, User $actor, bool $active = true): ProductCommissionRate
    {
        if (! $actor->isAdmin()) {
            abort(403);
        }

        $this->assertRate($ratePercent);

        $rate = ProductCommissionRate::query()->updateOrCreate(
            ['product_id' => $product->id],
            [
                'rate_percent' => $ratePercent,
                'is_active' => $active,
                'updated_by' => $actor->id,
            ]
        );

        ActivityLogger::log('marketer.product_rate', 'به‌روزرسانی نرخ پایه پورسانت', 'marketer', $product, [
            'rate' => $ratePercent,
        ]);

        return $rate;
    }

    public function setMarketerRate(User $marketer, Product $product, string $ratePercent, User $actor, bool $active = true): MarketerCommissionRate
    {
        return $this->setMarketerCooperation(
            $marketer,
            $product,
            $active ? MarketerCommissionRate::COOPERATION_AGREED : MarketerCommissionRate::COOPERATION_EXCLUDED,
            $active ? $ratePercent : null,
            $actor
        );
    }

    public function setMarketerCooperation(
        User $marketer,
        Product $product,
        string $cooperationStatus,
        ?string $ratePercent,
        User $actor
    ): MarketerCommissionRate {
        if (! $actor->isAdmin()) {
            abort(403);
        }

        if ($cooperationStatus === MarketerCommissionRate::COOPERATION_AGREED) {
            if ($ratePercent === null || $ratePercent === '') {
                throw ValidationException::withMessages([
                    'rate_percent' => 'برای همکاری دارای نرخ، تعیین درصد الزامی است.',
                ]);
            }
            $this->assertRate($ratePercent);
            $payload = [
                'rate_percent' => $ratePercent,
                'cooperation_status' => MarketerCommissionRate::COOPERATION_AGREED,
                'is_active' => true,
                'updated_by' => $actor->id,
            ];
        } elseif ($cooperationStatus === MarketerCommissionRate::COOPERATION_EXCLUDED) {
            $payload = [
                'rate_percent' => $ratePercent ?? 0,
                'cooperation_status' => MarketerCommissionRate::COOPERATION_EXCLUDED,
                'is_active' => false,
                'updated_by' => $actor->id,
            ];
        } else {
            throw ValidationException::withMessages([
                'cooperation_status' => 'وضعیت همکاری نامعتبر است.',
            ]);
        }

        $rate = MarketerCommissionRate::query()->updateOrCreate(
            [
                'marketer_user_id' => $marketer->id,
                'product_id' => $product->id,
            ],
            $payload
        );

        ActivityLogger::log('marketer.marketer_rate', 'به‌روزرسانی نرخ/وضعیت اختصاصی پورسانت', 'marketer', $marketer, [
            'product_id' => $product->id,
            'cooperation_status' => $cooperationStatus,
            'rate' => $cooperationStatus === MarketerCommissionRate::COOPERATION_AGREED ? $ratePercent : null,
        ]);

        return $rate;
    }

    /**
     * @return array{rate_percent: string, source: string}|null
     */
    public function resolveEffectiveRate(User $marketer, Product $product): ?array
    {
        $specific = MarketerCommissionRate::query()
            ->where('marketer_user_id', $marketer->id)
            ->where('product_id', $product->id)
            ->where('cooperation_status', MarketerCommissionRate::COOPERATION_AGREED)
            ->where('is_active', true)
            ->first();

        if ($specific) {
            return [
                'rate_percent' => (string) $specific->rate_percent,
                'source' => MarketerCommission::RATE_SOURCE_MARKETER,
            ];
        }

        $excluded = MarketerCommissionRate::query()
            ->where('marketer_user_id', $marketer->id)
            ->where('product_id', $product->id)
            ->where('cooperation_status', MarketerCommissionRate::COOPERATION_EXCLUDED)
            ->exists();

        if ($excluded) {
            return null;
        }

        $base = ProductCommissionRate::query()
            ->where('product_id', $product->id)
            ->where('is_active', true)
            ->first();

        if ($base) {
            return [
                'rate_percent' => (string) $base->rate_percent,
                'source' => MarketerCommission::RATE_SOURCE_PRODUCT,
            ];
        }

        return null;
    }

    public function calculateAmount(string $saleAmount, string $ratePercent): string
    {
        // commission = sale * rate / 100
        return bcdiv(bcmul($saleAmount, $ratePercent, 6), '100', 2);
    }

    private function assertRate(string $ratePercent): void
    {
        if (! is_numeric($ratePercent) || bccomp($ratePercent, '0', 4) < 0 || bccomp($ratePercent, '100', 4) > 0) {
            throw ValidationException::withMessages([
                'rate_percent' => 'نرخ پورسانت باید بین ۰ تا ۱۰۰ باشد.',
            ]);
        }
    }
}
