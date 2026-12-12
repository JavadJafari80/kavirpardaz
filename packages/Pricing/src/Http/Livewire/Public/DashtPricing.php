<?php

namespace Packages\Pricing\Http\Livewire\Public;

use Packages\Pricing\Http\Livewire\Concerns\DownloadsInstantProforma;
use Packages\Pricing\Http\Livewire\Concerns\EmitsPhoneQuoteSelection;
use Packages\Pricing\Http\Livewire\Concerns\InteractsWithPlanSelection;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Sales\Models\Quote;
use Packages\Sales\Services\CheckoutService;
use Packages\Pricing\Services\ModulePricingService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The Dasht store-software calculator.
 *
 * Versions are products (calculator_type = dasht), levels are the pricing
 * plans of each product, subsystems are plan modules and extras/installation
 * services are plan options. All pricing runs through ModulePricingService.
 */
class DashtPricing extends Component
{
    use DownloadsInstantProforma;
    use EmitsPhoneQuoteSelection;
    use InteractsWithPlanSelection;

    public ?int $productId = null;

    public ?int $planId = null;

    public ?int $taxRateId = null;

    public array $calculation = [];

    public function mount(?int $productId = null, ?int $planId = null, string $uiMode = 'public'): void
    {
        $this->uiMode = $uiMode;
        $versions = $this->versions;

        if ($productId && $versions->contains('id', $productId)) {
            $this->productId = (int) $productId;
        } else {
            $this->productId = (int) ($versions->first()?->id ?? 0) ?: null;
        }

        $plans = $this->plans;

        if ($planId && $plans->contains('id', $planId)) {
            $this->planId = (int) $planId;
        } else {
            $this->planId = (int) ($plans->firstWhere('is_featured')?->id ?? $plans->first()?->id ?? 0) ?: null;
        }

        $this->bootProformaDefaults();
        $this->resetPlanState();
    }

    protected function resolveProformaPlan(): ?PricingPlan
    {
        return $this->plan;
    }

    /**
     * All active Dasht version products, ordered by the catalog sort order.
     */
    public function getVersionsProperty(): Collection
    {
        return Product::query()
            ->active()
            ->where('calculator_type', Product::CALCULATOR_DASHT)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'short_description', 'hero_image', 'sort_order', 'calculator_type']);
    }

    public function getVersionProperty(): ?Product
    {
        return $this->productId ? $this->versions->find($this->productId) : null;
    }

    /**
     * The levels (plans) of the selected version.
     */
    public function getPlansProperty(): Collection
    {
        if (! $this->productId) {
            return collect();
        }

        return PricingPlan::query()
            ->active()
            ->where('product_id', $this->productId)
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function getPlanProperty(): ?PricingPlan
    {
        return $this->planId ? PricingPlan::with(['product', 'taxRate'])->find($this->planId) : null;
    }

    public function getGroupedModulesProperty(): array
    {
        $plan = $this->plan;

        if (! $plan) {
            return [];
        }

        return app(ModulePricingService::class)->groupedModules($plan);
    }

    public function getOptionsProperty(): Collection
    {
        $plan = $this->plan;

        if (! $plan) {
            return collect();
        }

        return $plan->options()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    protected function currentPlan(): ?PricingPlan
    {
        return $this->plan;
    }

    public function switchVersion(int $productId): void
    {
        if (! $this->versions->contains('id', $productId)) {
            return;
        }

        $this->productId = $productId;
        $plans = $this->plans;
        $this->planId = (int) ($plans->firstWhere('is_featured')?->id ?? $plans->first()?->id ?? 0) ?: null;
        $this->resetPlanState();
    }

    public function switchPlan(int $planId): void
    {
        if (! $this->plans->contains('id', $planId)) {
            return;
        }

        $this->planId = $planId;
        $this->resetPlanState();
    }

    public function resetPlanState(): void
    {
        $this->taxRateId = null;
        $this->resetInteractionState();

        $plan = $this->plan;

        if (! $plan) {
            $this->calculation = [];

            return;
        }

        $this->taxRateId = $plan->tax_rate_id ? (int) $plan->tax_rate_id : null;
        $this->resetSelections();

        foreach ($this->options as $option) {
            $quantity = $option->required_module_id
                && ! isset($this->selectedModules[(int) $option->required_module_id])
                ? 0
                : (int) $option->default_quantity;

            $this->optionQuantities[(int) $option->id] = max(0, $quantity);
        }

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
                $this->taxRateId
            );
            $this->optionQuantities = $this->calculation['option_quantities'];
            $this->validationErrors = [];
            $this->pushPhoneQuoteSelection();
        } catch (ValidationException $e) {
            $this->validationErrors = $e->errors();
            $this->prerequisiteMessage = $e->errors()['module_selection'][0] ?? $this->prerequisiteMessage;
            $this->calculation = [];
        } catch (\Throwable) {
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
            Quote::FAMILY_DASHT,
            $plan->slug,
            array_keys($this->selectedModules),
            $this->optionQuantities,
            null,
            $this->calculation
        );
    }

    /**
     * Modules of the current plan keyed by id, for prerequisite badges.
     */
    public function getModulesByIdProperty(): Collection
    {
        $plan = $this->plan;

        if (! $plan) {
            return collect();
        }

        return $plan->modules()->where('is_active', true)->get()->keyBy('id');
    }

    public function render()
    {
        return view('livewire.public.dasht-pricing', [
            'versions' => $this->versions,
            'version' => $this->version,
            'plans' => $this->plans,
            'plan' => $this->plan,
            'groupedModules' => $this->groupedModules,
            'options' => $this->options,
            'modulesById' => $this->modulesById,
        ]);
    }
}
