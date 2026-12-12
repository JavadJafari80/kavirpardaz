<?php

namespace Packages\Pricing\Services;

use Packages\Pricing\Models\PricingDiscountTier;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingPackage;
use Packages\Pricing\Models\PricingPlan;
use Illuminate\Support\Collection;

/**
 * Picks exactly one composition discount for a Sepidar-style module selection.
 *
 * Priority:
 * 1) exact package module-set match
 * 2) single selected module → that module's dedicated discount
 * 3) tiered discount by module count
 */
class ModuleCompositionDiscountResolver
{
    public const TYPE_PACKAGE = 'package';

    public const TYPE_SINGLE_MODULE = 'single_module';

    public const TYPE_TIER = 'tier';

    public const TYPE_NONE = 'none';

    /**
     * @param  array<int, PricingModule>|Collection<int, PricingModule>  $selectedModules
     * @return array{
     *   type: string,
     *   percent: int,
     *   label: string,
     *   module_count: int,
     *   package_id: int|null,
     *   package_name: string|null,
     *   tier_id: int|null,
     *   module_id: int|null,
     *   reason: string
     * }
     */
    public function resolve(PricingPlan $plan, array|Collection $selectedModules): array
    {
        $modules = collect($selectedModules)
            ->filter(fn ($module) => $module instanceof PricingModule)
            ->unique(fn (PricingModule $module) => (int) $module->id)
            ->values();
        $selectedIds = $modules
            ->map(fn (PricingModule $module) => (int) $module->id)
            ->sort()
            ->values()
            ->all();
        $moduleCount = count($selectedIds);

        $none = [
            'type' => self::TYPE_NONE,
            'percent' => 0,
            'label' => '',
            'module_count' => $moduleCount,
            'package_id' => null,
            'package_name' => null,
            'tier_id' => null,
            'module_id' => null,
            'reason' => 'هیچ قانون تخفیف ترکیبی برای این انتخاب فعال نیست.',
        ];

        if ($moduleCount === 0) {
            return $none;
        }

        $packageMatch = $this->matchExactPackage($plan, $selectedIds);
        if ($packageMatch !== null) {
            $percent = max(0, min(100, (int) ($packageMatch->discount_percent ?? 0)));

            return [
                'type' => self::TYPE_PACKAGE,
                'percent' => $percent,
                'label' => 'تخفیف بسته «'.$packageMatch->name.'»',
                'module_count' => $moduleCount,
                'package_id' => (int) $packageMatch->id,
                'package_name' => $packageMatch->name,
                'tier_id' => null,
                'module_id' => null,
                'reason' => 'مجموعه ماژول‌های انتخاب‌شده دقیقاً با بسته «'.$packageMatch->name.'» برابر است.',
            ];
        }

        if ($moduleCount === 1) {
            /** @var PricingModule $module */
            $module = $modules->first();
            $percent = max(0, min(100, (int) ($module->discount_percent ?? 0)));

            return [
                'type' => self::TYPE_SINGLE_MODULE,
                'percent' => $percent,
                'label' => $percent > 0
                    ? 'تخفیف اختصاصی «'.$module->name.'»'
                    : '',
                'module_count' => 1,
                'package_id' => null,
                'package_name' => null,
                'tier_id' => null,
                'module_id' => (int) $module->id,
                'reason' => $percent > 0
                    ? 'فقط یک ماژول انتخاب شده و تخفیف اختصاصی همان ماژول اعمال می‌شود.'
                    : 'فقط یک ماژول انتخاب شده ولی تخفیف اختصاصی آن صفر است.',
            ];
        }

        $tier = $this->matchTier($plan, $moduleCount);
        if ($tier !== null) {
            $percent = max(0, min(100, (int) $tier->discount_percent));

            return [
                'type' => self::TYPE_TIER,
                'percent' => $percent,
                'label' => 'تخفیف پلکانی ('.$tier->label().')',
                'module_count' => $moduleCount,
                'package_id' => null,
                'package_name' => null,
                'tier_id' => (int) $tier->id,
                'module_id' => null,
                'reason' => 'ترکیب با هیچ بسته‌ای مطابقت ندارد و تعداد ماژول‌ها در بازه پلکانی قرار دارد.',
            ];
        }

        return array_merge($none, [
            'reason' => 'بیش از یک ماژول انتخاب شده، با هیچ بسته‌ای برابر نیست و پلهٔ فعالی برای این تعداد تعریف نشده است.',
        ]);
    }

    /**
     * @param  array<int, int>  $selectedIds  sorted unique ids
     */
    protected function matchExactPackage(PricingPlan $plan, array $selectedIds): ?PricingPackage
    {
        if ($plan->relationLoaded('packages')) {
            $packages = $plan->packages->where('is_active', true)->values();
            $packages->loadMissing('modules');
        } else {
            $packages = $plan->packages()->active()->with('modules')->orderBy('sort_order')->orderBy('id')->get();
        }

        $matches = [];

        foreach ($packages as $package) {
            $packageIds = $package->modules
                ->map(fn ($module) => (int) $module->id)
                ->sort()
                ->values()
                ->all();

            if ($packageIds === $selectedIds) {
                $matches[] = $package;
            }
        }

        if ($matches === []) {
            return null;
        }

        usort($matches, function (PricingPackage $a, PricingPackage $b) {
            $percentCmp = (int) $b->discount_percent <=> (int) $a->discount_percent;
            if ($percentCmp !== 0) {
                return $percentCmp;
            }

            $sortCmp = (int) $a->sort_order <=> (int) $b->sort_order;

            return $sortCmp !== 0 ? $sortCmp : ((int) $a->id <=> (int) $b->id);
        });

        return $matches[0];
    }

    protected function matchTier(PricingPlan $plan, int $moduleCount): ?PricingDiscountTier
    {
        $tiers = $plan->relationLoaded('discountTiers')
            ? $plan->discountTiers->where('is_active', true)
            : $plan->discountTiers()->active()->orderBy('min_modules')->orderBy('id')->get();

        /** @var PricingDiscountTier|null $match */
        $match = $tiers
            ->filter(fn (PricingDiscountTier $tier) => $tier->matchesCount($moduleCount))
            ->sortBy([
                ['discount_percent', 'desc'],
                ['min_modules', 'asc'],
                ['id', 'asc'],
            ])
            ->first();

        return $match;
    }
}
