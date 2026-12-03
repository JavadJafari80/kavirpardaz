<?php

namespace Packages\Pricing\Http\Livewire\Concerns;

use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingPlan;

/**
 * Shared selection interaction logic for the public plan based calculators
 * (module toggling with prerequisites/disabled rules, quantity options and
 * the prerequisite modal). All pricing itself stays in ModulePricingService;
 * this trait only keeps the interaction flow in one place.
 */
trait InteractsWithPlanSelection
{
    public array $selectedModules = [];

    public array $optionQuantities = [];

    public array $validationErrors = [];

    public ?string $prerequisiteMessage = null;

    public bool $showPrerequisiteModal = false;

    public string $prerequisiteModalTitle = 'پیش‌نیازهای این آیتم';

    public array $prerequisiteMissing = [];

    /**
     * The plan the interaction currently works against.
     */
    abstract protected function currentPlan(): ?PricingPlan;

    /**
     * Called whenever a manual selection changes (module toggled).
     */
    protected function onSelectionChange(): void {}

    protected function resetInteractionState(): void
    {
        $this->selectedModules = [];
        $this->optionQuantities = [];
        $this->validationErrors = [];
        $this->showPrerequisiteModal = false;
        $this->prerequisiteMissing = [];
        $this->prerequisiteMessage = null;
        $this->closePrerequisiteModal();
    }

    /**
     * Pre-selects the modules that are required or selected by default.
     */
    protected function resetSelections(): void
    {
        $plan = $this->currentPlan();

        $this->selectedModules = [];

        if (! $plan) {
            return;
        }

        foreach ($plan->modules()->where('is_active', true)->get() as $module) {
            if ($module->isSelectedByDefault()) {
                $this->selectedModules[(int) $module->id] = true;
            }
        }
    }

    public function toggleModule(int $moduleId): void
    {
        $plan = $this->currentPlan();

        if (! $plan) {
            return;
        }

        $module = $plan->modules()->where('is_active', true)->where('id', $moduleId)->first();

        if (! $module || $module->is_required) {
            return;
        }

        $blockers = $this->disabledBlockersFor($module);

        if ($blockers !== []) {
            $this->closePrerequisiteModal();
            $this->prerequisiteModalTitle = 'این آیتم غیرفعال شده است';
            $this->prerequisiteMessage = '«'.$module->name.'» با انتخاب «'.implode('، ', $blockers).'» غیرفعال شده است. برای تغییر آن ابتدا «'.implode('، ', $blockers).'» را حذف کنید.';
            $this->prerequisiteMissing = $blockers;
            $this->showPrerequisiteModal = true;

            return;
        }

        $this->onSelectionChange();
        $this->closePrerequisiteModal();

        if (isset($this->selectedModules[$moduleId])) {
            unset($this->selectedModules[$moduleId]);
            $this->removeDependents();
        } else {
            $missing = $this->missingPrerequisites($module);

            if ($missing !== []) {
                $this->prerequisiteMessage = 'برای انتخاب «'.$module->name.'» ابتدا این موارد را انتخاب کنید: '.implode('، ', $missing);
                $this->prerequisiteMissing = $missing;
                $this->showPrerequisiteModal = true;

                return;
            }

            $this->selectedModules[$moduleId] = true;
        }

        $this->recalculate();
    }

    public function closePrerequisiteModal(): void
    {
        $this->showPrerequisiteModal = false;
        $this->prerequisiteModalTitle = 'پیش‌نیازهای این آیتم';
        $this->prerequisiteMissing = [];
        $this->prerequisiteMessage = null;
    }

    public function setOptionQuantity(int $optionId, int $quantity): void
    {
        $plan = $this->currentPlan();

        if (! $plan) {
            return;
        }

        $option = $plan->options()->where('is_active', true)->where('id', $optionId)->first();

        if (! $option) {
            return;
        }

        if ($option->required_module_id
            && ! isset($this->selectedModules[(int) $option->required_module_id])) {
            $this->optionQuantities[$optionId] = 0;
            $this->recalculate();

            return;
        }

        $this->optionQuantities[$optionId] = $option->clampQuantity($quantity);
        $this->recalculate();
    }

    public function incrementOption(int $optionId): void
    {
        $this->setOptionQuantity($optionId, ((int) ($this->optionQuantities[$optionId] ?? 0)) + 1);
    }

    public function decrementOption(int $optionId): void
    {
        $this->setOptionQuantity($optionId, ((int) ($this->optionQuantities[$optionId] ?? 0)) - 1);
    }

    /**
     * @return array<int, string> names of the missing prerequisites
     */
    protected function missingPrerequisites(PricingModule $module): array
    {
        $plan = $this->currentPlan();

        if (! $plan) {
            return [];
        }

        $modules = $plan->modules()->where('is_active', true)->get()->keyBy('id');
        $missing = [];

        foreach ($module->prerequisiteGroups() as $group) {
            $satisfied = false;

            foreach ($group as $prerequisiteId) {
                if (isset($this->selectedModules[$prerequisiteId])) {
                    $satisfied = true;

                    break;
                }
            }

            if ($satisfied) {
                continue;
            }

            $names = [];

            foreach ($group as $prerequisiteId) {
                $names[] = $modules->get($prerequisiteId)?->name ?? 'پیش‌نیاز انتخاب‌نشده';
            }

            $missing[] = implode(' یا ', $names);
        }

        return $missing;
    }

    /**
     * @return array<int, string> names of the selected modules blocking this one
     */
    protected function disabledBlockersFor(PricingModule $module): array
    {
        $plan = $this->currentPlan();

        if (! $plan) {
            return [];
        }

        $blockerIds = array_values(array_intersect(
            $module->disabledByModuleIds(),
            array_map('intval', array_keys($this->selectedModules))
        ));

        if ($blockerIds === []) {
            return [];
        }

        return $plan
            ?->modules()
            ->whereIn('id', $blockerIds)
            ->pluck('name')
            ->all() ?? [];
    }

    protected function removeDependents(): void
    {
        $plan = $this->currentPlan();

        if (! $plan) {
            return;
        }

        $modules = $plan->modules()->where('is_active', true)->get();

        do {
            $changed = false;

            foreach ($modules as $module) {
                $moduleId = (int) $module->id;

                if (! isset($this->selectedModules[$moduleId]) || $module->is_required) {
                    continue;
                }

                foreach ($module->prerequisiteGroups() as $group) {
                    $satisfied = false;

                    foreach ($group as $prerequisiteId) {
                        if (isset($this->selectedModules[$prerequisiteId])) {
                            $satisfied = true;

                            break;
                        }
                    }

                    if (! $satisfied) {
                        unset($this->selectedModules[$moduleId]);
                        $changed = true;

                        break;
                    }
                }
            }
        } while ($changed);
    }
}
