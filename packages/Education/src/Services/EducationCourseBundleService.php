<?php

namespace Packages\Education\Services;

use App\Models\User;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;

class EducationCourseBundleService
{
    public const PURCHASE_TYPE = 'course_bundle';

    public function __construct(
        private EducationPriceService $prices,
        private EducationAccessService $access,
    ) {}

    /**
     * Server-side price of the modules that can be bought with the course right now.
     * Already-owned modules are left out of the amount so they are not charged again.
     * A listed module without a firm price blocks the whole purchase.
     *
     * @return array{
     *     status: string,
     *     modules: list<array{id: int, title: string, amount: string}>,
     *     module_ids: list<int>,
     *     total: string,
     *     count: int,
     *     note: string
     * }
     */
    public function quote(Course $course, ?User $user = null): array
    {
        $course->loadMissing('modules');

        $empty = [
            'status' => 'empty',
            'modules' => [],
            'module_ids' => [],
            'total' => '0.00',
            'count' => 0,
            'note' => '',
        ];

        $listed = $course->modules
            ->each(fn (Module $module) => $module->setRelation('course', $course))
            ->filter(fn (Module $module) => $module->isPubliclyListed())
            ->unique('id')
            ->values();

        if ($listed->contains(fn (Module $module) => $module->priceOnRequest())) {
            return [
                'status' => 'inquiry',
                'modules' => [],
                'module_ids' => [],
                'total' => '0.00',
                'count' => 0,
                'note' => 'استعلام قیمت دوره',
            ];
        }

        $eligible = $listed
            ->filter(fn (Module $module) => $this->prices->purchasable($module))
            ->values();

        if ($eligible->isEmpty()) {
            return $empty;
        }

        $payable = $eligible;
        $skipped = 0;
        if ($user) {
            $payable = $eligible
                ->reject(fn (Module $module) => $this->access->ownsTarget($user, 'module', (int) $module->id))
                ->values();
            $skipped = $eligible->count() - $payable->count();
        }

        if ($payable->isEmpty()) {
            return [
                'status' => 'owned',
                'modules' => [],
                'module_ids' => [],
                'total' => '0.00',
                'count' => 0,
                'note' => 'ماژول‌های قابل خرید این دوره را از قبل دارید.',
            ];
        }

        $lines = [];
        $base = '0.00';
        foreach ($payable as $module) {
            $amount = $this->prices->current($module);
            $lines[] = [
                'id' => (int) $module->id,
                'title' => (string) $module->title,
                'list_amount' => $amount,
                'amount' => $amount,
            ];
            $base = bcadd($base, $amount, 2);
        }

        $percent = $this->activeDiscountPercent($course);
        $total = $this->applyPercent($base, $percent);
        $this->allocateDiscount($lines, $total, $percent);

        return [
            'status' => 'ready',
            'modules' => $lines,
            'module_ids' => array_map(fn (array $line) => $line['id'], $lines),
            'base_total' => $base,
            'discount_percent' => $percent,
            'total' => $total,
            'count' => count($lines),
            'note' => $skipped > 0
                ? 'ماژول‌هایی که قبلاً خریده‌اید در این مبلغ نیست.'
                : 'شامل تمام ماژول‌های فعلی دوره',
        ];
    }

    /**
     * Sum of module prices for the admin course list.
     * Free modules and modules sold by inquiry are left out because they have no firm amount.
     *
     * @return array{base: string, total: string, percent: ?string}
     */
    public function moduleSum(Course $course): array
    {
        $course->loadMissing('modules');
        $base = '0.00';
        foreach ($course->modules as $module) {
            if ($module->trashed() || $module->isFree() || $module->priceOnRequest()) {
                continue;
            }
            $base = bcadd($base, $this->prices->current($module), 2);
        }

        $percent = $this->activeDiscountPercent($course);

        return [
            'base' => $base,
            'total' => $this->applyPercent($base, $percent),
            'percent' => $percent,
        ];
    }

    public function activeDiscountPercent(Course $course): ?string
    {
        $percent = $course->discount_percent;
        if ($percent === null || $percent === '' || bccomp((string) $percent, '0', 2) !== 1) {
            return null;
        }
        if (bccomp((string) $percent, '100', 2) === 1) {
            $percent = '100';
        }
        if (! $this->discountWindowOpen($course)) {
            return null;
        }

        return bcadd((string) $percent, '0', 2);
    }

    public function applyPercent(string $amount, ?string $percent): string
    {
        if ($percent === null) {
            return bcadd($amount, '0', 2);
        }

        $keep = bcsub('100', $percent, 2);

        return bcdiv(bcmul($amount, $keep, 4), '100', 2);
    }

    /**
     * @param  list<array{id: int, title: string, list_amount: string, amount: string}>  $lines
     */
    private function allocateDiscount(array &$lines, string $total, ?string $percent): void
    {
        if ($percent === null || $lines === []) {
            return;
        }

        $allocated = '0.00';
        $last = count($lines) - 1;
        foreach ($lines as $index => &$line) {
            if ($index === $last) {
                $line['amount'] = bcsub($total, $allocated, 2);

                continue;
            }
            $line['amount'] = $this->applyPercent($line['list_amount'], $percent);
            $allocated = bcadd($allocated, $line['amount'], 2);
        }
        unset($line);
    }

    private function discountWindowOpen(Course $course): bool
    {
        $now = now();
        if ($course->sale_starts_at && $course->sale_starts_at->gt($now)) {
            return false;
        }
        if ($course->sale_ends_at && $course->sale_ends_at->lt($now)) {
            return false;
        }

        return true;
    }
}
