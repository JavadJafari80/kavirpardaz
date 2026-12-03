<?php

namespace Packages\Pricing\Http\Livewire\Public;

use Packages\Pricing\Http\Livewire\Concerns\EmitsPhoneQuoteSelection;
use Packages\Pricing\Http\Livewire\Concerns\InteractsWithPlanSelection;
use Packages\Pricing\Models\PricingPlan;
use Packages\Pricing\Models\PricingQuestion;
use Packages\Catalog\Models\Product;
use Packages\Sales\Models\Quote;
use Packages\Pricing\Services\BundleQuestionService;
use Packages\Sales\Services\CheckoutService;
use Packages\Pricing\Services\ModulePricingService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The Sepidar Cloud subscription calculator.
 *
 * Ready plans are standard pricing plans of the cloud product rendered as
 * comparison cards; the custom bundle is the product's custom_bundle plan
 * driven by the bundle question engine. Subscription periods, the free-months
 * rule and per-user pricing all come from the general pricing engine data —
 * nothing product specific is hardcoded here.
 */
class CloudPricing extends Component
{
    use EmitsPhoneQuoteSelection;
    use InteractsWithPlanSelection;

    public ?int $productId = null;

    public int $periodMonths = 0;

    public array $payrollAddons = [];

    public array $answers = [];

    public array $bundleCalculation = [];

    public array $bundleHint = [];

    public function mount(?int $productId = null, string $uiMode = 'public'): void
    {
        $this->uiMode = $uiMode;
        $product = $this->product ?? Product::query()->where('calculator_type', Product::CALCULATOR_CLOUD)->active()->first();

        $this->productId = $product?->id;

        $bundlePlan = $this->bundlePlan;

        $this->periodMonths = (int) ($bundlePlan?->defaultPeriod()?->months ?? $this->plans->first()?->defaultPeriod()?->months ?? 0);

        $this->recalculate();
    }

    public function getProductProperty(): ?Product
    {
        return $this->productId
            ? Product::query()->where('calculator_type', Product::CALCULATOR_CLOUD)->active()->find($this->productId)
            : null;
    }

    /**
     * Ready-made plans (comparison cards).
     */
    public function getReadyPlansProperty(): Collection
    {
        if (! $this->product) {
            return collect();
        }

        return PricingPlan::query()
            ->active()
            ->where('product_id', $this->product->id)
            ->where('type', PricingPlan::TYPE_STANDARD)
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * The custom bundle plan of the product.
     */
    public function getBundlePlanProperty(): ?PricingPlan
    {
        if (! $this->product) {
            return null;
        }

        return PricingPlan::query()
            ->active()
            ->where('product_id', $this->product->id)
            ->where('type', PricingPlan::TYPE_CUSTOM_BUNDLE)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
    }

    public function getPlansProperty(): Collection
    {
        return $this->readyPlans;
    }

    /**
     * The periods offered by the bundle plan (fallback: first ready plan).
     */
    public function getPeriodsProperty(): Collection
    {
        $plan = $this->bundlePlan ?? $this->readyPlans->first();

        return $plan ? $plan->activePeriods->sortBy('sort_order')->values() : collect();
    }

    public function getQuestionsProperty(): Collection
    {
        if (! $this->product) {
            return collect();
        }

        return app(BundleQuestionService::class)->activeQuestions($this->product);
    }

    public function getVisibleQuestionsProperty(): Collection
    {
        $service = app(BundleQuestionService::class);
        $visible = $service->visibleQuestionCodes($this->questions, $this->answers);

        return $this->questions->whereIn('code', $visible)->values();
    }

    public function getBundleUsersProperty(): int
    {
        $usersOption = $this->bundleUsersOption;

        if (! $usersOption) {
            return 0;
        }

        $extra = (int) ($this->optionQuantities[$usersOption->id] ?? 0);

        return max(0, (int) ($this->bundlePlan?->user_count ?? 0)) + $extra;
    }

    public function getBundleUsersOptionProperty()
    {
        $plan = $this->bundlePlan;

        if (! $plan) {
            return null;
        }

        return $plan->options()->where('is_active', true)->where('type', 'per_user')->orderBy('sort_order')->first();
    }

    protected function currentPlan(): ?PricingPlan
    {
        return $this->bundlePlan;
    }

    public function setPeriod(int $months): void
    {
        if (! $this->periods->firstWhere('months', $months)) {
            return;
        }

        $this->periodMonths = $months;
        $this->recalculate();
    }

    /**
     * Adds or removes the payroll module of a ready plan. The checkbox is
     * bound with wire:model.live; recalculation happens in readyCalculations.
     */
    public function togglePayroll(int $planId): void
    {
        if (! $this->readyPlans->contains('id', $planId)) {
            return;
        }

        $this->payrollAddons[$planId] = ! ($this->payrollAddons[$planId] ?? false);
    }

    /**
     * Answers a bundle question; dependent (downstream) questions are cleared
     * so their stale answers cannot silently drive the selection.
     */
    public function answer(string $questionCode, string $value): void
    {
        $service = app(BundleQuestionService::class);
        $questions = $this->questions;

        if (! $questions->firstWhere('code', $questionCode)) {
            return;
        }

        if (! $service->optionFor($questions, $questionCode, $value)) {
            return;
        }

        $this->answers[$questionCode] = $value;

        foreach ($service->dependentQuestionCodes($questions, $questionCode) as $dependent) {
            unset($this->answers[$dependent]);
        }

        $this->applyAnswerSelection();
    }

    /**
     * Sets the total user count through the user_count question or stepper.
     */
    public function setBundleUsers(int $totalUsers): void
    {
        $usersOption = $this->bundleUsersOption;
        $plan = $this->bundlePlan;

        if (! $usersOption || ! $plan) {
            return;
        }

        $included = max(0, (int) $plan->user_count);
        $extra = max((int) $usersOption->min_quantity, $totalUsers - $included);
        $extra = min($extra, (int) $usersOption->max_quantity);

        $this->optionQuantities[$usersOption->id] = $extra;

        $usersQuestion = $this->questions->firstWhere('input_type', PricingQuestion::TYPE_USER_COUNT);

        if ($usersQuestion) {
            $this->answers[$usersQuestion->code] = (string) max(1, $totalUsers);
        }

        $this->recalculate();
    }

    public function resetBundle(): void
    {
        $this->answers = [];
        $this->resetSelections();
        $this->recalculate();
    }

    /**
     * Applies the question-engine selection, then recalculates. Manual
     * adjustments made through toggleModule() keep working until the next
     * answer changes the selection again (same behaviour as the reference).
     */
    protected function applyAnswerSelection(): void
    {
        $plan = $this->bundlePlan;
        $service = app(BundleQuestionService::class);

        if (! $plan) {
            $this->recalculate();

            return;
        }

        $resolved = $service->resolveModuleIds($plan, $this->questions, $this->answers);
        $this->selectedModules = [];

        foreach ($resolved as $moduleId) {
            $this->selectedModules[$moduleId] = true;
        }

        $this->recalculate();
    }

    /**
     * The period used for the bundle calculation (or null for one-time plans).
     */
    public function getBundlePeriodProperty()
    {
        $plan = $this->bundlePlan;

        if (! $plan) {
            return null;
        }

        return $plan->periodByMonths($this->periodMonths) ?? $plan->defaultPeriod();
    }

    /**
     * Ready-plan calculations for the comparison cards.
     *
     * @return array<int, array{plan: PricingPlan, calculation: array, payroll_module: PricingModule|null, payroll_on: bool}>
     */
    public function getReadyCalculationsProperty(): array
    {
        $service = app(ModulePricingService::class);
        $result = [];

        foreach ($this->readyPlans as $plan) {
            $period = $plan->periodByMonths($this->periodMonths) ?? $plan->defaultPeriod();

            $payrollModule = $plan->modules()->where('is_active', true)
                ->where('is_required', false)
                ->where('category', 'addon')
                ->orderBy('sort_order')->first();

            $moduleIds = $plan->modules()
                ->where('is_active', true)
                ->where(fn ($q) => $q->where('is_required', true)->orWhere('is_default_selected', true))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $payrollOn = (bool) ($this->payrollAddons[$plan->id] ?? false);

            if ($payrollOn && $payrollModule) {
                $moduleIds[] = (int) $payrollModule->id;
            }

            try {
                $calculation = $service->calculate(
                    $plan,
                    $moduleIds,
                    [],
                    null,
                    $plan->tax_rate_id ? (int) $plan->tax_rate_id : null,
                    false,
                    null,
                    $period
                );
            } catch (ValidationException) {
                $calculation = [];
            }

            $result[] = [
                'plan' => $plan,
                'calculation' => $calculation,
                'payroll_module' => $payrollModule,
                'payroll_on' => $payrollOn,
            ];
        }

        return $result;
    }

    /**
     * Proceeds to checkout with a ready plan (plus the payroll addon when
     * toggled) and the currently selected period.
     */
    public function buyReadyPlan(int $planId)
    {
        $entry = collect($this->readyCalculations)->firstWhere('plan.id', $planId);

        if (! $entry) {
            return;
        }

        $plan = $entry['plan'];
        $moduleIds = collect($entry['calculation']['items'])
            ->filter(fn ($item) => in_array($item['type'], ['module', 'base'], true))
            ->pluck('id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        $period = $plan->periodByMonths($this->periodMonths) ?? $plan->defaultPeriod();

        if ($this->isEmbeddedSelectionMode()) {
            $this->emitPhoneQuoteSelection(
                Quote::FAMILY_CLOUD,
                $plan->slug,
                $moduleIds,
                [],
                $period?->months,
                $entry['calculation'] ?? []
            );

            return;
        }

        return $this->redirect(CheckoutService::checkoutUrl(
            $plan,
            $moduleIds,
            [],
            $period?->months
        ));
    }

    /**
     * Proceeds to checkout with the custom bundle selection, extra users and
     * the selected subscription period.
     */
    public function buyCustomBundle()
    {
        $plan = $this->bundlePlan;

        if (! $plan) {
            return;
        }

        $period = $this->bundlePeriod;

        if ($this->isEmbeddedSelectionMode()) {
            $this->emitPhoneQuoteSelection(
                Quote::FAMILY_CLOUD,
                $plan->slug,
                array_keys($this->selectedModules),
                $this->optionQuantities,
                $period?->months,
                $this->bundleCalculation
            );

            return;
        }

        return $this->redirect(CheckoutService::checkoutUrl(
            $plan,
            array_keys($this->selectedModules),
            $this->optionQuantities,
            $period?->months
        ));
    }

    public function recalculate(): void
    {
        $plan = $this->bundlePlan;

        if (! $plan) {
            $this->bundleCalculation = [];
            $this->bundleHint = [];

            return;
        }

        try {
            $this->bundleCalculation = app(ModulePricingService::class)->calculate(
                $plan,
                array_keys($this->selectedModules),
                $this->optionQuantities,
                null,
                $plan->tax_rate_id ? (int) $plan->tax_rate_id : null,
                false,
                null,
                $this->bundlePeriod
            );
            $this->optionQuantities = $this->bundleCalculation['option_quantities'];
            $this->validationErrors = [];
        } catch (ValidationException $e) {
            $this->validationErrors = $e->errors();
            $this->prerequisiteMessage = $e->errors()['module_selection'][0] ?? $this->prerequisiteMessage;
            $this->bundleCalculation = [];
        } catch (\Throwable) {
            $this->validationErrors['general'] = 'خطا در محاسبه قیمت.';
            $this->bundleCalculation = [];
        }

        $this->bundleHint = $this->computeBundleHint();
    }

    private function computeBundleHint(): array
    {
        $plan = $this->bundlePlan;

        if (! $plan) {
            return [];
        }

        $service = app(BundleQuestionService::class);
        $visible = $service->visibleQuestionCodes($this->questions, $this->answers);
        $unanswered = collect($visible)
            ->filter(function ($code) {
                $question = $this->questions->firstWhere('code', $code);

                if (! $question || $question->isUserCount()) {
                    return false;
                }

                return ($this->answers[$code] ?? null) === null;
            })
            ->values();

        $usersOption = $this->bundleUsersOption;

        if ($unanswered->isNotEmpty()) {
            return [
                'state' => 'incomplete',
                'message' => 'برای محاسبه دقیق بسته، به سؤال‌های باقی‌مانده پاسخ دهید؛ قیمت با هر پاسخ به‌روز می‌شود.',
            ];
        }

        $hasUsersQuestion = $this->questions->contains(fn ($q) => $q->isUserCount());

        if ($hasUsersQuestion && ($this->answers[$this->questions->firstWhere('input_type', PricingQuestion::TYPE_USER_COUNT)?->code] ?? null) === null) {
            return [
                'state' => 'incomplete',
                'message' => 'تعداد کاربران را مشخص کنید.',
            ];
        }

        $extraUsers = $usersOption ? (int) ($this->optionQuantities[$usersOption->id] ?? 0) : 0;
        $match = $service->matchingReadyPlan($this->product, $plan, array_keys($this->selectedModules));

        if ($match && $extraUsers === 0) {
            return [
                'state' => 'match',
                'message' => 'این انتخاب با «'.$match->name.'» یکی است؛ می‌توانید همین بسته آماده را نهایی کنید.',
                'plan_id' => (int) $match->id,
            ];
        }

        return [
            'state' => 'ready',
            'message' => 'بسته شما آماده است؛ می‌توانید درخواست خرید ثبت کنید.',
        ];
    }

    public function render()
    {
        return view('livewire.public.cloud-pricing', [
            'product' => $this->product,
            'readyCalculations' => $this->readyCalculations,
            'bundlePlan' => $this->bundlePlan,
            'bundlePeriod' => $this->bundlePeriod,
            'periods' => $this->periods,
            'questions' => $this->questions,
            'visibleQuestions' => $this->visibleQuestions,
            'bundleUsers' => $this->bundleUsers,
            'bundleUsersOption' => $this->bundleUsersOption,
        ]);
    }
}
