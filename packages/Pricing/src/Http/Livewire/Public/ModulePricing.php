<?php

namespace Packages\Pricing\Http\Livewire\Public;

use Packages\Pricing\Http\Livewire\Concerns\DownloadsInstantProforma;
use Packages\Pricing\Http\Livewire\Concerns\EmitsPhoneQuoteSelection;
use Packages\Pricing\Http\Livewire\Concerns\InteractsWithPlanSelection;
use Packages\Pricing\Models\PricingPlan;
use Packages\Sales\Models\Quote;
use Packages\Sales\Services\CheckoutService;
use Packages\Pricing\Services\ModulePricingService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ModulePricing extends Component
{
    use DownloadsInstantProforma;
    use EmitsPhoneQuoteSelection;
    use InteractsWithPlanSelection;

    public ?int $productId = null;

    public ?int $planId = null;

    public ?int $packageId = null;

    public ?int $taxRateId = null;

    public bool $applyConcurrent = false;

    public array $calculation = [];

    public function mount(?int $productId = null, ?int $planId = null, string $uiMode = 'public'): void
    {
        $this->uiMode = $uiMode;
        $this->productId = $productId;
        $this->planId = $planId;

        $plans = $this->plans;

        if ($this->planId && ! $plans->contains('id', $this->planId)) {
            $this->planId = null;
        }

        if (! $this->planId) {
            $this->planId = $plans->first()?->id;
        }

        $this->bootProformaDefaults();
        $this->resetPlanState();
    }

    protected function resolveProformaPlan(): ?PricingPlan
    {
        return $this->plan;
    }

    public function getPlansProperty()
    {
        $query = PricingPlan::active()->with('product')->orderBy('is_featured', 'desc')->orderBy('sort_order')->orderBy('id');

        if ($this->productId) {
            $query->where('product_id', $this->productId);
        }

        return $query->get();
    }

    public function getPlanProperty(): ?PricingPlan
    {
        return $this->planId ? PricingPlan::with(['product', 'taxRate'])->find($this->planId) : null;
    }

    public function getPackagesProperty()
    {
        return $this->plan
            ? $this->plan->packages()->where('is_active', true)->get()
            : collect();
    }

    public function getGroupedModulesProperty(): array
    {
        $plan = $this->plan;

        if (! $plan) {
            return [];
        }

        return app(ModulePricingService::class)->groupedModules($plan);
    }

    public function getOptionsProperty()
    {
        $plan = $this->plan;

        return $plan ? app(ModulePricingService::class)->activeOptions($plan) : [];
    }

    public function getPrerequisiteNamesProperty(): array
    {
        $plan = $this->plan;

        if (! $plan) {
            return [];
        }

        $modules = $plan->modules()->where('is_active', true)->get()->keyBy('id');
        $map = [];

        foreach ($modules as $module) {
            $groups = [];

            foreach ($module->prerequisiteGroups() as $group) {
                $names = [];

                foreach ($group as $prerequisiteId) {
                    if ($modules->has($prerequisiteId)) {
                        $names[] = $modules[$prerequisiteId]->name;
                    }
                }

                if ($names !== []) {
                    $groups[] = implode(' یا ', $names);
                }
            }

            if ($groups !== []) {
                $map[(int) $module->id] = $groups;
            }
        }

        return $map;
    }

    protected function currentPlan(): ?PricingPlan
    {
        return $this->plan;
    }

    protected function onSelectionChange(): void
    {
        $this->packageId = null;
    }

    public function switchPlan(int $planId): void
    {
        if (! $this->plans->contains('id', $planId)) {
            return;
        }

        $this->planId = $planId;
        $this->resetPlanState();
    }

    public function applyPackage($packageId = null): void
    {
        $plan = $this->plan;

        if (! $plan) {
            return;
        }

        $packageId = $packageId ? (int) $packageId : null;
        $this->packageId = null;
        $this->closePrerequisiteModal();
        $this->resetSelections();

        if ($packageId) {
            $package = $plan->packages()
                ->where('is_active', true)
                ->with('modules')
                ->find($packageId);

            if (! $package) {
                return;
            }

            foreach ($package->modules as $module) {
                if ($module->is_active) {
                    $this->selectedModules[(int) $module->id] = true;
                }
            }

            $this->packageId = (int) $package->id;
        }

        $this->recalculate();
    }

    public function resetPlanState(): void
    {
        $this->packageId = null;
        $this->taxRateId = null;
        $this->applyConcurrent = false;
        $this->resetInteractionState();

        $plan = $this->plan;

        if (! $plan) {
            $this->calculation = [];

            return;
        }

        $this->taxRateId = $plan->tax_rate_id ? (int) $plan->tax_rate_id : null;
        $this->resetSelections();

        foreach ($plan->options()->where('is_active', true)->get() as $option) {
            $quantity = $option->required_module_id
                && ! isset($this->selectedModules[(int) $option->required_module_id])
                ? 0
                : (int) $option->default_quantity;

            $this->optionQuantities[(int) $option->id] = max(0, $quantity);
        }

        $this->recalculate();
    }

    public function updatedApplyConcurrent(): void
    {
        $this->recalculate();
    }

    public function proceedToCheckout()
    {
        $plan = $this->plan;

        if (! $plan) {
            return;
        }

        if ($this->isEmbeddedSelectionMode()) {
            $this->pushPhoneQuoteSelection();

            return;
        }

        try {
            $url = CheckoutService::checkoutUrl(
                $plan,
                array_keys($this->selectedModules),
                $this->optionQuantities
            );
        } catch (\Throwable) {
            $this->validationErrors['general'] = 'امکان ثبت سفارش برای این انتخاب‌ها فراهم نیست.';

            return;
        }

        return $this->redirect($url);
    }

    public function recalculate(): void
    {
        $plan = $this->plan;

        if (! $plan) {
            $this->calculation = [];

            return;
        }

        try {
            $this->calculation = app(ModulePricingService::class)->calculate(
                $plan,
                array_keys($this->selectedModules),
                $this->optionQuantities,
                null,
                $this->taxRateId,
                $this->applyConcurrent
            );
            $this->optionQuantities = $this->calculation['option_quantities'];
            $this->validationErrors = [];
            $this->pushPhoneQuoteSelection();
        } catch (ValidationException $e) {
            $this->validationErrors = $e->errors();
            $this->prerequisiteMessage = $e->errors()['module_selection'][0] ?? $this->prerequisiteMessage;
            $this->calculation = [];
        } catch (\Throwable $e) {
            $this->validationErrors['general'] = 'خطا در محاسبه قیمت.';
            $this->calculation = [];
        }
    }

    protected function pushPhoneQuoteSelection(): void
    {
        $plan = $this->plan;

        if (! $plan) {
            return;
        }

        $this->emitPhoneQuoteSelection(
            Quote::FAMILY_SEPIDAR,
            $plan->slug,
            array_keys($this->selectedModules),
            $this->optionQuantities,
            null,
            $this->calculation,
            $this->applyConcurrent
        );
    }

    public function render()
    {
        return view('livewire.public.module-pricing', [
            'plans' => $this->plans,
            'plan' => $this->plan,
            'packages' => $this->packages,
            'groupedModules' => $this->groupedModules,
            'options' => $this->options,
            'prerequisiteNames' => $this->prerequisiteNames,
            'categories' => PricingPlan::CATEGORIES,
        ]);
    }
}
