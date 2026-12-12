<?php

namespace Packages\Pricing\Http\Livewire\Admin;

use Packages\Pricing\Models\PricingDiscountTier;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingOption;
use Packages\Pricing\Models\PricingPackage;
use Packages\Pricing\Models\PricingPeriod;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\TaxRate;
use App\Services\ActivityLogger;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class PricingPlanManager extends Component
{
    public $plans = [];

    public bool $showPlans = true;

    public bool $showModules = false;

    public ?int $activePlanId = null;

    public $activePlan = null;

    public $modules = [];

    public $options = [];

    public $packages = [];

    public $discountTiers = [];

    public $periods = [];

    public $planModules = [];

    // Plan form
    public bool $showPlanForm = false;

    public ?int $editingPlanId = null;

    public ?int $productId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $currency = 'ریال';

    public string $badge = '';

    public string $level = '';

    public string $type = PricingPlan::TYPE_STANDARD;

    public float $basePrice = 0;

    public float $discountPercent = 0;

    public bool $promoIsActive = false;

    public string $promoLabel = '';

    public float $concurrentDiscountPercent = 0;

    public float $concurrentDiscountAmount = 0;

    public string $concurrentDiscountLabel = '';

    public array $concurrentTriggerModuleIds = [];

    public $formModules = [];

    public int $userCount = 0;

    public int $companyCount = 0;

    public ?int $taxRateId = null;

    public bool $isActive = true;

    public bool $isFeatured = false;

    public int $sortOrder = 0;

    // Module form
    public bool $showModuleForm = false;

    public ?int $editingModuleId = null;

    public string $moduleName = '';

    public string $moduleCode = '';

    public string $moduleDescription = '';

    public string $moduleCategory = PricingPlan::CATEGORY_SYSTEM;

    public float $modulePrice = 0;

    public int $moduleDiscountPercent = 0;

    public string $moduleBillingMode = PricingPlan::BILLING_ONE_TIME;

    public bool $moduleIsRequired = false;

    public bool $moduleIsDefaultSelected = false;

    public bool $moduleIsPromoExcluded = false;

    public array $modulePrerequisiteGroups = [];

    public array $moduleDisabledByModuleIds = [];

    public bool $moduleIsActive = true;

    public int $moduleSortOrder = 0;

    // Option form
    public bool $showOptionForm = false;

    public ?int $editingOptionId = null;

    public string $optionName = '';

    public string $optionDescription = '';

    public string $optionType = PricingOption::TYPE_FIXED;

    public ?int $optionRequiredModuleId = null;

    public string $optionUnitLabel = 'عدد';

    public float $optionUnitPrice = 0;

    public int $optionDiscountPercent = 0;

    public string $optionBillingMode = PricingPlan::BILLING_ONE_TIME;

    /** Per-period unit price overrides: period_id => price string. */
    public array $optionPeriodPrices = [];

    public int $optionMinQuantity = 0;

    public int $optionMaxQuantity = 100;

    public int $optionDefaultQuantity = 0;

    public bool $optionIsActive = true;

    public int $optionSortOrder = 0;

    // Package form
    public bool $showPackageForm = false;

    public ?int $editingPackageId = null;

    public string $packageName = '';

    public int $packageDiscountPercent = 0;

    public bool $packageIsActive = true;

    public int $packageSortOrder = 0;

    public array $packageModuleIds = [];

    // Discount tier form
    public bool $showTierForm = false;

    public ?int $editingTierId = null;

    public int $tierMinModules = 2;

    public ?int $tierMaxModules = 5;

    public int $tierDiscountPercent = 15;

    public int $tierSortOrder = 0;

    public bool $tierIsActive = true;

    // Period form
    public bool $showPeriodForm = false;

    public ?int $editingPeriodId = null;

    public string $periodName = '';

    public int $periodMonths = 12;

    public int $periodFreeMonths = 0;

    public float $periodDiscountPercent = 0;

    public bool $periodIsDefault = false;

    public bool $periodIsActive = true;

    public int $periodSortOrder = 0;

    public function mount(): void
    {
        $this->loadPlans();
    }

    public function loadPlans(): void
    {
        $this->plans = PricingPlan::with('product')
            ->withCount(['modules', 'options', 'packages'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function openPlanForm(?int $planId = null): void
    {
        $this->resetValidation();
        $this->editingPlanId = $planId;
        $this->showPlanForm = true;
        $this->formModules = [];

        if ($planId) {
            $plan = PricingPlan::findOrFail($planId);
            $this->productId = $plan->product_id;
            $this->name = $plan->name;
            $this->slug = $plan->slug;
            $this->description = $plan->description ?? '';
            $this->currency = $plan->currency ?: 'ریال';
            $this->badge = $plan->badge ?? '';
            $this->level = $plan->level ?? '';
            $this->type = $plan->type ?: PricingPlan::TYPE_STANDARD;
            $this->basePrice = (float) $plan->base_price;
            $this->discountPercent = (float) $plan->discount_percent;
            $this->promoIsActive = (bool) $plan->promo_is_active;
            $this->promoLabel = $plan->promo_label ?? '';
            $this->concurrentDiscountPercent = (float) $plan->concurrent_discount_percent;
            $this->concurrentDiscountAmount = (float) $plan->concurrent_discount_amount;
            $this->concurrentDiscountLabel = $plan->concurrent_discount_label ?? '';
            $this->concurrentTriggerModuleIds = $plan->concurrentTriggerIds();
            $this->userCount = (int) $plan->user_count;
            $this->companyCount = (int) $plan->company_count;
            $this->taxRateId = $plan->tax_rate_id;
            $this->isActive = (bool) $plan->is_active;
            $this->isFeatured = (bool) $plan->is_featured;
            $this->sortOrder = (int) $plan->sort_order;
            $this->formModules = $plan->modules()->get(['id', 'name', 'category'])->all();
        } else {
            $this->reset([
                'productId', 'name', 'slug', 'description', 'currency', 'badge', 'level', 'basePrice',
                'discountPercent', 'promoIsActive', 'promoLabel', 'concurrentDiscountPercent',
                'concurrentDiscountAmount', 'concurrentDiscountLabel', 'concurrentTriggerModuleIds',
                'userCount', 'companyCount', 'taxRateId', 'sortOrder',
            ]);
            $this->currency = 'ریال';
            $this->type = PricingPlan::TYPE_STANDARD;
            $this->isActive = true;
            $this->isFeatured = false;
        }

        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closePlanForm(): void
    {
        $this->showPlanForm = false;
        $this->editingPlanId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function updatedName(): void
    {
        if (! $this->editingPlanId && $this->slug === '') {
            $this->slug = Str::slug($this->name);
        }
    }

    public function savePlan(): void
    {
        $this->validate([
            'name' => 'required|string|max:200',
            'slug' => 'nullable|string|max:200|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/|unique:pricing_plans,slug,'.($this->editingPlanId ?? 'NULL').',id',
            'productId' => 'nullable|exists:products,id',
            'currency' => 'required|string|max:20',
            'level' => 'nullable|string|max:50',
            'type' => 'required|in:'.implode(',', array_keys(PricingPlan::PLAN_TYPES)),
            'basePrice' => 'required|numeric|min:0',
            'discountPercent' => 'required|numeric|min:0|max:100',
            'promoLabel' => 'nullable|string|max:255',
            'concurrentDiscountPercent' => 'required|numeric|min:0|max:100',
            'concurrentDiscountAmount' => 'required|numeric|min:0',
            'concurrentDiscountLabel' => 'nullable|string|max:255',
            'concurrentTriggerModuleIds' => 'nullable|array',
            'taxRateId' => 'nullable|exists:tax_rates,id',
        ]);

        $triggerIds = [];

        if ($this->editingPlanId && $this->concurrentTriggerModuleIds !== []) {
            $triggerIds = PricingModule::where('pricing_plan_id', $this->editingPlanId)
                ->whereIn('id', array_map('intval', $this->concurrentTriggerModuleIds))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $payload = [
            'product_id' => $this->productId,
            'tax_rate_id' => $this->taxRateId,
            'name' => $this->name,
            'slug' => $this->resolveSlug(),
            'description' => $this->description ?: null,
            'currency' => $this->currency ?: 'ریال',
            'badge' => $this->badge ?: null,
            'level' => $this->level ?: null,
            'type' => $this->type,
            'base_price' => $this->basePrice,
            'discount_percent' => $this->discountPercent,
            'promo_is_active' => $this->promoIsActive,
            'promo_label' => $this->promoLabel ?: null,
            'concurrent_discount_percent' => $this->concurrentDiscountPercent,
            'concurrent_discount_amount' => $this->concurrentDiscountAmount,
            'concurrent_discount_label' => $this->concurrentDiscountLabel ?: null,
            'concurrent_trigger_module_ids' => $triggerIds,
            'user_count' => $this->userCount,
            'company_count' => $this->companyCount,
            'is_active' => $this->isActive,
            'is_featured' => $this->isFeatured,
            'sort_order' => $this->sortOrder,
        ];

        try {
            if ($this->editingPlanId) {
                $plan = PricingPlan::findOrFail($this->editingPlanId);
                $plan->update($payload);
                ActivityLogger::log('update', 'ویرایش طرح قیمت‌گذاری: '.$this->name, 'pricing', $plan);
                session()->flash('success', 'طرح قیمت‌گذاری بروزرسانی شد.');
            } else {
                $plan = PricingPlan::create($payload);
                ActivityLogger::log('create', 'ایجاد طرح قیمت‌گذاری: '.$this->name, 'pricing', $plan);
                session()->flash('success', 'طرح قیمت‌گذاری جدید ایجاد شد.');
            }

            $this->closePlanForm();
            $this->loadPlans();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره طرح قیمت‌گذاری.');
        }
    }

    private function resolveSlug(): string
    {
        $slug = $this->slug ?: Str::slug($this->name);

        if ($slug === '') {
            $slug = 'plan-'.Str::lower(Str::random(8));
        }

        return $slug;
    }

    public function togglePlan(int $planId): void
    {
        $plan = PricingPlan::findOrFail($planId);
        $plan->update(['is_active' => ! $plan->is_active]);
        ActivityLogger::log('update', 'تغییر وضعیت طرح قیمت‌گذاری: '.$plan->name, 'pricing', $plan);
        session()->flash('success', 'وضعیت طرح قیمت‌گذاری تغییر کرد.');
        $this->loadPlans();
    }

    public function deletePlan(int $planId): void
    {
        $plan = PricingPlan::findOrFail($planId);
        $name = $plan->name;
        $plan->delete();
        ActivityLogger::log('delete', 'حذف طرح قیمت‌گذاری: '.$name, 'pricing');
        session()->flash('success', 'طرح قیمت‌گذاری حذف شد.');
        $this->loadPlans();
    }

    /**
     * Duplicates a plan with all of its modules, options, periods and
     * packages so new versions/levels start from an existing structure
     * without re-entering every price.
     */
    public function copyPlan(int $planId): void
    {
        $source = PricingPlan::with(['modules', 'options.periodPrices', 'periods', 'packages.modules', 'discountTiers'])->findOrFail($planId);

        $copy = $source->replicate()->fill([
            'name' => $source->name.' (کپی)',
            'slug' => $this->uniqueCopySlug($source->slug),
            'is_active' => false,
            'is_featured' => false,
        ]);
        $copy->save();

        $moduleIdMap = [];

        foreach ($source->modules as $module) {
            $newModule = $module->replicate()->fill(['pricing_plan_id' => $copy->id]);
            $newModule->save();
            $moduleIdMap[$module->id] = $newModule->id;
        }

        // Remap the structured rules onto the copied modules.
        foreach ($source->modules as $module) {
            $newId = $moduleIdMap[$module->id] ?? null;

            if (! $newId) {
                continue;
            }

            $groups = array_map(
                fn ($group) => array_map(fn ($id) => $moduleIdMap[$id] ?? null, (array) $group),
                $module->prerequisiteGroups()
            );
            $groups = array_values(array_filter($groups, fn ($group) => $group !== [] && ! in_array(null, $group, true)));

            $disabled = array_values(array_filter(
                array_map(fn ($id) => $moduleIdMap[$id] ?? null, $module->disabledByModuleIds())
            ));

            PricingModule::whereKey($newId)->update([
                'prerequisite_ids' => $groups,
                'disabled_by_module_ids' => $disabled,
            ]);
        }

        foreach ($source->options as $option) {
            $newOption = $option->replicate()->fill([
                'pricing_plan_id' => $copy->id,
                'required_module_id' => $option->required_module_id ? ($moduleIdMap[$option->required_module_id] ?? null) : null,
            ]);
            $newOption->save();

            foreach ($option->periodPrices as $periodPrice) {
                $newPrice = $periodPrice->replicate()->fill(['pricing_option_id' => $newOption->id]);
                $newPrice->save();
            }
        }

        $periodIdMap = [];

        foreach ($source->periods as $period) {
            $newPeriod = $period->replicate()->fill(['pricing_plan_id' => $copy->id]);
            $newPeriod->save();
            $periodIdMap[$period->id] = $newPeriod->id;
        }

        // Re-point option price overrides to the copied periods.
        foreach ($copy->options()->with('periodPrices')->get() as $copiedOption) {
            foreach ($copiedOption->periodPrices as $priceOverride) {
                $remapped = $periodIdMap[$priceOverride->pricing_period_id] ?? null;

                if (! $remapped) {
                    $priceOverride->delete();

                    continue;
                }

                PricingOption::query()->find($copiedOption->id)
                    ->periodPrices()
                    ->where('pricing_period_id', $priceOverride->pricing_period_id)
                    ->update(['pricing_period_id' => $remapped]);
            }
        }

        foreach ($source->packages as $package) {
            $newPackage = $package->replicate()->fill(['pricing_plan_id' => $copy->id]);
            $newPackage->save();
            $newPackage->modules()->sync(array_values(array_filter(array_map(
                fn ($id) => $moduleIdMap[$id] ?? null,
                $package->modules->pluck('id')->all()
            ))));
        }

        foreach ($source->discountTiers as $tier) {
            $tier->replicate()->fill(['pricing_plan_id' => $copy->id])->save();
        }

        ActivityLogger::log('create', 'کپی طرح قیمت‌گذاری: '.$source->name, 'pricing', $copy);
        session()->flash('success', 'کپی طرح «'.$source->name.'» ایجاد شد (غیرفعال).');
        $this->loadPlans();
    }

    private function uniqueCopySlug(string $slug): string
    {
        $base = $slug.'-copy';
        $candidate = $base;
        $attempt = 1;

        while (PricingPlan::where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.(++$attempt);
        }

        return $candidate;
    }

    public function manageModules(int $planId): void
    {
        $this->activePlanId = $planId;
        $this->loadActivePlan();
        $this->showPlans = false;
        $this->showModules = true;
    }

    public function backToPlans(): void
    {
        $this->showPlans = true;
        $this->showModules = false;
        $this->activePlanId = null;
        $this->activePlan = null;
        $this->modules = [];
        $this->options = [];
        $this->packages = [];
        $this->discountTiers = [];
        $this->periods = [];
        $this->planModules = [];
        $this->loadPlans();
    }

    public function loadActivePlan(): void
    {
        $this->activePlan = PricingPlan::with(['product', 'taxRate'])->findOrFail($this->activePlanId);
        $this->modules = $this->activePlan->modules()->get();
        $this->options = $this->activePlan->options()->with(['requiredModule', 'periodPrices'])->get();
        $this->packages = $this->activePlan->packages()->with('modules')->get();
        $this->discountTiers = $this->activePlan->discountTiers()->get();
        $this->periods = $this->activePlan->periods()->get();
        $this->planModules = $this->activePlan->modules()->get(['id', 'name', 'category'])->all();
    }

    public function openModuleForm(?int $moduleId = null): void
    {
        $this->resetValidation();
        $this->editingModuleId = $moduleId;
        $this->showModuleForm = true;

        if ($moduleId) {
            $module = $this->planModuleQuery()->findOrFail($moduleId);
            $this->moduleName = $module->name;
            $this->moduleCode = $module->code ?? '';
            $this->moduleDescription = $module->description ?? '';
            $this->moduleCategory = $module->category;
            $this->modulePrice = (float) $module->price;
            $this->moduleDiscountPercent = (int) ($module->discount_percent ?? 0);
            $this->moduleBillingMode = $module->billing_mode ?: PricingPlan::BILLING_ONE_TIME;
            $this->moduleIsRequired = (bool) $module->is_required;
            $this->moduleIsDefaultSelected = (bool) $module->is_default_selected;
            $this->moduleIsPromoExcluded = (bool) $module->is_promo_excluded;
            $this->modulePrerequisiteGroups = $module->prerequisiteGroups();
            $this->moduleDisabledByModuleIds = $module->disabledByModuleIds();
            $this->moduleIsActive = (bool) $module->is_active;
            $this->moduleSortOrder = (int) $module->sort_order;
        } else {
            $this->reset([
                'moduleName', 'moduleCode', 'moduleDescription', 'modulePrice', 'moduleDiscountPercent',
                'moduleIsRequired', 'moduleIsDefaultSelected', 'moduleIsPromoExcluded',
                'modulePrerequisiteGroups', 'moduleDisabledByModuleIds', 'moduleSortOrder',
            ]);
            $this->moduleCategory = PricingPlan::CATEGORY_SYSTEM;
            $this->moduleBillingMode = PricingPlan::BILLING_ONE_TIME;
            $this->moduleDiscountPercent = 0;
            $this->moduleIsActive = true;
        }

        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeModuleForm(): void
    {
        $this->showModuleForm = false;
        $this->editingModuleId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function addPrerequisiteGroup(): void
    {
        $this->modulePrerequisiteGroups[] = [];
    }

    public function removePrerequisiteGroup(int $index): void
    {
        unset($this->modulePrerequisiteGroups[$index]);
        $this->modulePrerequisiteGroups = array_values($this->modulePrerequisiteGroups);
    }

    public function saveModule(): void
    {
        $this->validate([
            'moduleName' => 'required|string|max:200',
            'moduleCode' => [
                'nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('pricing_modules', 'code')
                    ->where(fn ($query) => $query->where('pricing_plan_id', $this->activePlanId))
                    ->ignore($this->editingModuleId),
            ],
            'moduleCategory' => 'required|in:'.implode(',', array_keys(PricingPlan::CATEGORIES)),
            'modulePrice' => 'required|numeric|min:0',
            'moduleDiscountPercent' => 'nullable|integer|min:0|max:100',
            'moduleBillingMode' => 'required|in:'.PricingPlan::BILLING_ONE_TIME.','.PricingPlan::BILLING_MONTHLY,
            'modulePrerequisiteGroups' => 'nullable|array',
            'moduleDisabledByModuleIds' => 'nullable|array',
        ]);

        if (! $this->activePlanId) {
            return;
        }

        $validIds = $this->planModuleQuery()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $groups = [];

        foreach ($this->modulePrerequisiteGroups as $group) {
            $ids = array_intersect(array_map('intval', (array) $group), $validIds);
            $ids = array_values(array_diff($ids, [(int) $this->editingModuleId]));

            if ($ids !== []) {
                $groups[] = $ids;
            }
        }

        $disabledByIds = array_intersect(
            array_map('intval', (array) $this->moduleDisabledByModuleIds),
            $validIds
        );
        $disabledByIds = array_values(array_diff($disabledByIds, [(int) $this->editingModuleId]));

        $payload = [
            'pricing_plan_id' => $this->activePlanId,
            'name' => $this->moduleName,
            'code' => $this->moduleCode ?: null,
            'description' => $this->moduleDescription ?: null,
            'category' => $this->moduleCategory,
            'price' => $this->modulePrice,
            'discount_percent' => max(0, min(100, (int) $this->moduleDiscountPercent)),
            'billing_mode' => $this->moduleBillingMode,
            'is_required' => $this->moduleIsRequired,
            'prerequisite_ids' => $groups,
            'disabled_by_module_ids' => $disabledByIds,
            'is_default_selected' => $this->moduleIsDefaultSelected,
            'is_promo_excluded' => $this->moduleIsPromoExcluded,
            'is_active' => $this->moduleIsActive,
            'sort_order' => $this->moduleSortOrder,
        ];

        try {
            if ($this->editingModuleId) {
                $module = $this->planModuleQuery()->findOrFail($this->editingModuleId);
                $module->update($payload);
                session()->flash('success', 'ماژول بروزرسانی شد.');
            } else {
                PricingModule::create($payload);
                session()->flash('success', 'ماژول جدید ایجاد شد.');
            }

            $this->closeModuleForm();
            $this->loadActivePlan();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره ماژول.');
        }
    }

    public function toggleModule(int $moduleId): void
    {
        $module = $this->planModuleQuery()->findOrFail($moduleId);
        $module->update(['is_active' => ! $module->is_active]);
        session()->flash('success', 'وضعیت ماژول تغییر کرد.');
        $this->loadActivePlan();
    }

    public function updateModuleDiscount(int $moduleId, mixed $value): void
    {
        if (! is_numeric($value) || str_contains((string) $value, '.') || (int) $value != $value) {
            session()->flash('error', 'درصد تخفیف باید عدد صحیح بین ۰ تا ۱۰۰ باشد.');

            return;
        }

        $percent = (int) $value;
        if ($percent < 0 || $percent > 100) {
            session()->flash('error', 'درصد تخفیف باید عدد صحیح بین ۰ تا ۱۰۰ باشد.');

            return;
        }

        $module = $this->planModuleQuery()->findOrFail($moduleId);
        $module->update(['discount_percent' => $percent]);
        session()->flash('success', 'تخفیف ماژول «'.$module->name.'» ذخیره شد.');
        $this->loadActivePlan();
    }

    public function updateOptionDiscount(int $optionId, mixed $value): void
    {
        if (! is_numeric($value) || str_contains((string) $value, '.') || (int) $value != $value) {
            session()->flash('error', 'درصد تخفیف باید عدد صحیح بین ۰ تا ۱۰۰ باشد.');

            return;
        }

        $percent = (int) $value;
        if ($percent < 0 || $percent > 100) {
            session()->flash('error', 'درصد تخفیف باید عدد صحیح بین ۰ تا ۱۰۰ باشد.');

            return;
        }

        $option = $this->planOptionQuery()->findOrFail($optionId);
        $option->update(['discount_percent' => $percent]);
        session()->flash('success', 'تخفیف امکان جانبی «'.$option->name.'» ذخیره شد.');
        $this->loadActivePlan();
    }

    public function deleteModule(int $moduleId): void
    {
        $this->planModuleQuery()->findOrFail($moduleId)->delete();
        session()->flash('success', 'ماژول حذف شد.');
        $this->loadActivePlan();
    }

    public function openOptionForm(?int $optionId = null): void
    {
        $this->resetValidation();
        $this->editingOptionId = $optionId;
        $this->showOptionForm = true;
        $this->optionPeriodPrices = [];

        if ($optionId) {
            $option = $this->planOptionQuery()->with('periodPrices')->findOrFail($optionId);
            $this->optionName = $option->name;
            $this->optionDescription = $option->description ?? '';
            $this->optionType = $option->type;
            $this->optionRequiredModuleId = $option->required_module_id;
            $this->optionUnitLabel = $option->unit_label;
            $this->optionUnitPrice = (float) $option->unit_price;
            $this->optionDiscountPercent = (int) ($option->discount_percent ?? 0);
            $this->optionBillingMode = $option->billing_mode ?: PricingPlan::BILLING_ONE_TIME;
            $this->optionMinQuantity = (int) $option->min_quantity;
            $this->optionMaxQuantity = (int) $option->max_quantity;
            $this->optionDefaultQuantity = (int) $option->default_quantity;
            $this->optionIsActive = (bool) $option->is_active;
            $this->optionSortOrder = (int) $option->sort_order;

            foreach ($option->periodPrices as $priceOverride) {
                $this->optionPeriodPrices[$priceOverride->pricing_period_id] = (string) $priceOverride->unit_price;
            }
        } else {
            $this->reset([
                'optionName', 'optionDescription', 'optionType', 'optionRequiredModuleId',
                'optionUnitPrice', 'optionDiscountPercent', 'optionMinQuantity', 'optionDefaultQuantity', 'optionSortOrder',
            ]);
            $this->optionType = PricingOption::TYPE_FIXED;
            $this->optionUnitLabel = 'عدد';
            $this->optionDiscountPercent = 0;
            $this->optionBillingMode = PricingPlan::BILLING_ONE_TIME;
            $this->optionMaxQuantity = 100;
            $this->optionIsActive = true;
        }

        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeOptionForm(): void
    {
        $this->showOptionForm = false;
        $this->editingOptionId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function saveOption(): void
    {
        $this->validate([
            'optionName' => 'required|string|max:200',
            'optionType' => 'required|in:'.implode(',', array_keys(PricingOption::TYPES)),
            'optionUnitPrice' => 'required|numeric|min:0',
            'optionDiscountPercent' => 'nullable|integer|min:0|max:100',
            'optionBillingMode' => 'required|in:'.PricingPlan::BILLING_ONE_TIME.','.PricingPlan::BILLING_MONTHLY,
            'optionMinQuantity' => 'required|integer|min:0',
            'optionMaxQuantity' => 'required|integer|min:0',
            'optionDefaultQuantity' => 'required|integer|min:0',
        ]);

        if (! $this->activePlanId) {
            return;
        }

        $requiredModuleId = null;

        if ($this->optionRequiredModuleId) {
            $requiredModuleId = $this->planModuleQuery()
                ->where('id', $this->optionRequiredModuleId)
                ->value('id');
        }

        $payload = [
            'pricing_plan_id' => $this->activePlanId,
            'name' => $this->optionName,
            'description' => $this->optionDescription ?: null,
            'type' => $this->optionType,
            'required_module_id' => $requiredModuleId,
            'unit_label' => $this->optionUnitLabel ?: 'عدد',
            'unit_price' => $this->optionUnitPrice,
            'discount_percent' => max(0, min(100, (int) $this->optionDiscountPercent)),
            'billing_mode' => $this->optionBillingMode,
            'min_quantity' => $this->optionMinQuantity,
            'max_quantity' => $this->optionMaxQuantity,
            'default_quantity' => $this->optionDefaultQuantity,
            'is_active' => $this->optionIsActive,
            'sort_order' => $this->optionSortOrder,
        ];

        try {
            if ($this->editingOptionId) {
                $option = $this->planOptionQuery()->findOrFail($this->editingOptionId);
                $option->update($payload);
            } else {
                $option = PricingOption::create($payload);
            }

            $this->syncOptionPeriodPrices($option);

            session()->flash('success', $this->editingOptionId ? 'امکان جانبی بروزرسانی شد.' : 'امکان جانبی جدید ایجاد شد.');
            $this->closeOptionForm();
            $this->loadActivePlan();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره امکان جانبی.');
        }
    }

    /**
     * Persists the per-period unit price overrides of an option. Empty values
     * remove the override so the option falls back to its base unit price.
     */
    private function syncOptionPeriodPrices(PricingOption $option): void
    {
        $validPeriodIds = PricingPeriod::where('pricing_plan_id', $this->activePlanId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($this->optionPeriodPrices as $periodId => $price) {
            $periodId = (int) $periodId;

            if (! in_array($periodId, $validPeriodIds, true)) {
                continue;
            }

            $price = trim((string) $price);

            if ($price === '') {
                PricingOption::query()->find($option->id)
                    ->periodPrices()
                    ->where('pricing_period_id', $periodId)
                    ->delete();

                continue;
            }

            if (! is_numeric($price) || (float) $price < 0) {
                continue;
            }

            $option->periodPrices()->updateOrCreate(
                ['pricing_period_id' => $periodId],
                ['unit_price' => $price]
            );
        }
    }

    public function deleteOption(int $optionId): void
    {
        $this->planOptionQuery()->findOrFail($optionId)->delete();
        session()->flash('success', 'امکان جانبی حذف شد.');
        $this->loadActivePlan();
    }

    public function openPackageForm(?int $packageId = null): void
    {
        $this->resetValidation();
        $this->editingPackageId = $packageId;
        $this->showPackageForm = true;

        if ($packageId) {
            $package = $this->activePlan
                ->packages()
                ->with('modules')
                ->findOrFail($packageId);
            $this->packageName = $package->name;
            $this->packageDiscountPercent = (int) ($package->discount_percent ?? 0);
            $this->packageIsActive = (bool) $package->is_active;
            $this->packageSortOrder = (int) $package->sort_order;
            $this->packageModuleIds = $package->modules->pluck('id')->map(fn ($id) => (int) $id)->all();
        } else {
            $this->reset([
                'packageName', 'packageDiscountPercent', 'packageModuleIds', 'packageSortOrder',
            ]);
            $this->packageDiscountPercent = 0;
            $this->packageIsActive = true;
        }

        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closePackageForm(): void
    {
        $this->showPackageForm = false;
        $this->editingPackageId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function savePackage(): void
    {
        $this->validate([
            'packageName' => 'required|string|max:200',
            'packageDiscountPercent' => 'nullable|integer|min:0|max:100',
            'packageModuleIds' => 'required|array|min:1',
        ]);

        if (! $this->activePlanId) {
            return;
        }

        $moduleIds = $this->planModuleQuery()
            ->whereIn('id', array_map('intval', $this->packageModuleIds))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $payload = [
            'pricing_plan_id' => $this->activePlanId,
            'name' => $this->packageName,
            'discount_percent' => max(0, min(100, (int) $this->packageDiscountPercent)),
            'is_active' => $this->packageIsActive,
            'sort_order' => $this->packageSortOrder,
        ];

        try {
            if ($this->editingPackageId) {
                $package = $this->activePlan->packages()->findOrFail($this->editingPackageId);
                $package->update($payload);
                $package->modules()->sync($moduleIds);
                session()->flash('success', 'بسته نرم‌افزاری بروزرسانی شد.');
            } else {
                $package = PricingPackage::create($payload);
                $package->modules()->sync($moduleIds);
                session()->flash('success', 'بسته نرم‌افزاری جدید ایجاد شد.');
            }

            $this->closePackageForm();
            $this->loadActivePlan();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره بسته نرم‌افزاری.');
        }
    }

    public function togglePackage(int $packageId): void
    {
        $package = $this->activePlan->packages()->findOrFail($packageId);
        $package->update(['is_active' => ! $package->is_active]);
        session()->flash('success', 'وضعیت بسته نرم‌افزاری تغییر کرد.');
        $this->loadActivePlan();
    }

    public function deletePackage(int $packageId): void
    {
        $this->activePlan->packages()->findOrFail($packageId)->delete();
        session()->flash('success', 'بسته نرم‌افزاری حذف شد.');
        $this->loadActivePlan();
    }

    // ------------------------------------------------------------------
    // Composition discount tiers
    // ------------------------------------------------------------------

    public function openTierForm(?int $tierId = null): void
    {
        $this->resetValidation();
        $this->editingTierId = $tierId;
        $this->showTierForm = true;

        if ($tierId) {
            $tier = $this->activePlan->discountTiers()->findOrFail($tierId);
            $this->tierMinModules = (int) $tier->min_modules;
            $this->tierMaxModules = $tier->max_modules !== null ? (int) $tier->max_modules : null;
            $this->tierDiscountPercent = (int) $tier->discount_percent;
            $this->tierSortOrder = (int) $tier->sort_order;
            $this->tierIsActive = (bool) $tier->is_active;
        } else {
            $this->reset(['tierMinModules', 'tierMaxModules', 'tierDiscountPercent', 'tierSortOrder']);
            $this->tierMinModules = 2;
            $this->tierMaxModules = 5;
            $this->tierDiscountPercent = 15;
            $this->tierIsActive = true;
        }

        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeTierForm(): void
    {
        $this->showTierForm = false;
        $this->editingTierId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function saveTier(): void
    {
        $this->validate([
            'tierMinModules' => 'required|integer|min:2',
            'tierMaxModules' => 'nullable|integer|min:2',
            'tierDiscountPercent' => 'required|integer|min:0|max:100',
        ]);

        if (! $this->activePlanId) {
            return;
        }

        $min = (int) $this->tierMinModules;
        $max = $this->tierMaxModules !== null && $this->tierMaxModules !== ''
            ? (int) $this->tierMaxModules
            : null;

        if ($max !== null && $max < $min) {
            $this->addError('tierMaxModules', 'حداکثر تعداد باید بزرگ‌تر یا مساوی حداقل باشد.');

            return;
        }

        if ($this->tierRangeOverlaps($min, $max, $this->editingTierId)) {
            $this->addError('tierMinModules', 'این بازه با پلهٔ دیگری هم‌پوشانی دارد.');

            return;
        }

        $payload = [
            'pricing_plan_id' => $this->activePlanId,
            'min_modules' => $min,
            'max_modules' => $max,
            'discount_percent' => max(0, min(100, (int) $this->tierDiscountPercent)),
            'sort_order' => (int) $this->tierSortOrder,
            'is_active' => $this->tierIsActive,
        ];

        try {
            if ($this->editingTierId) {
                $this->activePlan->discountTiers()->findOrFail($this->editingTierId)->update($payload);
                session()->flash('success', 'پله تخفیف بروزرسانی شد.');
            } else {
                PricingDiscountTier::create($payload);
                session()->flash('success', 'پله تخفیف جدید ایجاد شد.');
            }

            $this->closeTierForm();
            $this->loadActivePlan();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره پله تخفیف.');
        }
    }

    public function toggleTier(int $tierId): void
    {
        $tier = $this->activePlan->discountTiers()->findOrFail($tierId);
        $tier->update(['is_active' => ! $tier->is_active]);
        session()->flash('success', 'وضعیت پله تخفیف تغییر کرد.');
        $this->loadActivePlan();
    }

    public function deleteTier(int $tierId): void
    {
        $this->activePlan->discountTiers()->findOrFail($tierId)->delete();
        session()->flash('success', 'پله تخفیف حذف شد.');
        $this->loadActivePlan();
    }

    private function tierRangeOverlaps(int $min, ?int $max, ?int $ignoreId = null): bool
    {
        $tiers = $this->activePlan->discountTiers()->get();

        foreach ($tiers as $tier) {
            if ($ignoreId && (int) $tier->id === (int) $ignoreId) {
                continue;
            }

            $otherMin = (int) $tier->min_modules;
            $otherMax = $tier->max_modules !== null ? (int) $tier->max_modules : null;

            $leftMax = $max ?? PHP_INT_MAX;
            $rightMax = $otherMax ?? PHP_INT_MAX;

            if ($min <= $rightMax && $otherMin <= $leftMax) {
                return true;
            }
        }

        return false;
    }

    // ------------------------------------------------------------------
    // Subscription periods
    // ------------------------------------------------------------------

    public function openPeriodForm(?int $periodId = null): void
    {
        $this->resetValidation();
        $this->editingPeriodId = $periodId;
        $this->showPeriodForm = true;

        if ($periodId) {
            $period = PricingPeriod::where('pricing_plan_id', $this->activePlanId)->findOrFail($periodId);
            $this->periodName = $period->name;
            $this->periodMonths = (int) $period->months;
            $this->periodFreeMonths = (int) $period->free_months;
            $this->periodDiscountPercent = (float) $period->discount_percent;
            $this->periodIsDefault = (bool) $period->is_default;
            $this->periodIsActive = (bool) $period->is_active;
            $this->periodSortOrder = (int) $period->sort_order;
        } else {
            $this->reset([
                'periodName', 'periodMonths', 'periodFreeMonths', 'periodDiscountPercent',
                'periodIsDefault', 'periodSortOrder',
            ]);
            $this->periodMonths = 12;
            $this->periodIsActive = true;
        }

        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closePeriodForm(): void
    {
        $this->showPeriodForm = false;
        $this->editingPeriodId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function savePeriod(): void
    {
        $this->validate([
            'periodName' => 'required|string|max:50',
            'periodMonths' => 'required|integer|min:1|max:120',
            'periodFreeMonths' => 'required|integer|min:0|lte:periodMonths',
            'periodDiscountPercent' => 'required|numeric|min:0|max:100',
        ]);

        if (! $this->activePlanId) {
            return;
        }

        $payload = [
            'pricing_plan_id' => $this->activePlanId,
            'name' => $this->periodName,
            'months' => $this->periodMonths,
            'free_months' => $this->periodFreeMonths,
            'discount_percent' => $this->periodDiscountPercent,
            'is_default' => $this->periodIsDefault,
            'is_active' => $this->periodIsActive,
            'sort_order' => $this->periodSortOrder,
        ];

        try {
            if ($this->editingPeriodId) {
                PricingPeriod::where('pricing_plan_id', $this->activePlanId)
                    ->findOrFail($this->editingPeriodId)
                    ->update($payload);
                session()->flash('success', 'دوره اشتراک بروزرسانی شد.');
            } else {
                PricingPeriod::create($payload);
                session()->flash('success', 'دوره اشتراک جدید ایجاد شد.');
            }

            if ($this->periodIsDefault) {
                PricingPeriod::where('pricing_plan_id', $this->activePlanId)
                    ->where('is_default', true)
                    ->when($this->editingPeriodId, fn ($q) => $q->where('id', '!=', $this->editingPeriodId))
                    ->update(['is_default' => false]);
            }

            $this->closePeriodForm();
            $this->loadActivePlan();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره دوره اشتراک (ممکن است دوره‌ای با همین تعداد ماه وجود داشته باشد).');
        }
    }

    public function togglePeriod(int $periodId): void
    {
        $period = PricingPeriod::where('pricing_plan_id', $this->activePlanId)->findOrFail($periodId);
        $period->update(['is_active' => ! $period->is_active]);
        session()->flash('success', 'وضعیت دوره اشتراک تغییر کرد.');
        $this->loadActivePlan();
    }

    public function deletePeriod(int $periodId): void
    {
        PricingPeriod::where('pricing_plan_id', $this->activePlanId)->findOrFail($periodId)->delete();
        session()->flash('success', 'دوره اشتراک حذف شد.');
        $this->loadActivePlan();
    }

    private function planModuleQuery()
    {
        return PricingModule::where('pricing_plan_id', $this->activePlanId);
    }

    private function planOptionQuery()
    {
        return PricingOption::where('pricing_plan_id', $this->activePlanId);
    }

    public function render()
    {
        return view('livewire.admin.catalog.pricing-plan-manager', [
            'products' => Product::active()->orderBy('name')->get(),
            'taxRates' => TaxRate::active()->get(),
            'categories' => PricingPlan::CATEGORIES,
            'optionTypes' => PricingOption::TYPES,
        ])->layout('admin.layouts.master');
    }
}
