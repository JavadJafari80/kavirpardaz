<?php

namespace Packages\Pricing\Services;

use Packages\Pricing\Models\PricingAnswerAction;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingPeriod;
use Packages\Pricing\Models\PricingPlan;
use Packages\Pricing\Models\PricingQuestion;
use Packages\Pricing\Models\PricingQuestionOption;
use Packages\Catalog\Models\Product;
use Illuminate\Support\Collection;

/**
 * The bundle question engine.
 *
 * Turns user answers into an auto-selected module set of the custom-bundle
 * plan using the structured rules stored in pricing_answer_actions. No code
 * is stored or evaluated; every rule is a database row the admin can manage.
 *
 * The selection is recomputed from scratch on every call:
 *   required/default modules  +  select-actions of all answered options
 *   -  deselect-actions of all answered options
 * Questions whose visibility rules are not satisfied by the current answers
 * are ignored (their answers are considered stale).
 */
class BundleQuestionService
{
    /**
     * Active questions of a product with their options and answer actions.
     *
     * @return Collection<int, PricingQuestion>
     */
    public function activeQuestions(Product $product): Collection
    {
        return PricingQuestion::query()
            ->where('product_id', $product->id)
            ->where('is_active', true)
            ->with([
                'options' => fn ($q) => $q->where('is_active', true)
                    ->with(['actions' => fn ($a) => $a->with('targetModule')]),
            ])
            ->ordered()
            ->get();
    }

    /**
     * The question codes that are currently visible given the answers.
     * A question without rules is always visible; otherwise it is visible
     * when at least one rule (mode any) or all rules (mode all) pass.
     *
     * @param  array<string, string>  $answers  question_code => option_value
     * @return array<int, string>
     */
    public function visibleQuestionCodes(Collection $questions, array $answers): array
    {
        $visible = [];

        foreach ($questions as $question) {
            if ($this->isQuestionVisible($question, $answers)) {
                $visible[] = $question->code;
            }
        }

        return $visible;
    }

    public function isQuestionVisible(PricingQuestion $question, array $answers): bool
    {
        $rules = $question->visibilityRuleSet();

        if ($rules === []) {
            return true;
        }

        $results = array_map(function (array $rule) use ($answers): bool {
            $answer = $answers[$rule['question']] ?? null;

            if ($answer === null) {
                return false;
            }

            $contains = in_array($answer, $rule['values'], true);

            return $rule['operator'] === 'not_in' ? ! $contains : $contains;
        }, $rules);

        return $question->visibility_mode === 'all'
            ? ! in_array(false, $results, true)
            : in_array(true, $results, true);
    }

    /**
     * Question codes that become stale after the given answer changes, so the
     * UI can clear them. A question depends on another one when any of its
     * visibility rules references that question.
     *
     * @param  array<string, string>  $answers
     * @return array<int, string>
     */
    public function dependentQuestionCodes(Collection $questions, string $changedCode): array
    {
        $dependents = [];

        foreach ($questions as $question) {
            foreach ($question->visibilityRuleSet() as $rule) {
                if ($rule['question'] === $changedCode) {
                    $dependents[] = $question->code;

                    break;
                }
            }
        }

        return $dependents;
    }

    /**
     * Resolves the auto-selected module ids for the bundle plan from answers.
     * Answers for invisible questions are ignored; answers referencing
     * unknown option values are ignored.
     *
     * @param  array<string, string>  $answers  question_code => option_value
     * @return array<int, int> selected module ids (includes required/base modules)
     */
    public function resolveModuleIds(PricingPlan $plan, Collection $questions, array $answers): array
    {
        $modules = $plan->modules()->where('is_active', true)->get()->keyBy('id');

        $selected = [];

        foreach ($modules as $module) {
            if ($module->isSelectedByDefault()) {
                $selected[(int) $module->id] = true;
            }
        }

        $visible = $this->visibleQuestionCodes($questions, $answers);

        foreach ($questions as $question) {
            if (! in_array($question->code, $visible, true)) {
                continue;
            }

            $answer = $answers[$question->code] ?? null;

            if ($answer === null) {
                continue;
            }

            $option = $question->options->firstWhere('value', (string) $answer);

            if (! $option) {
                continue;
            }

            foreach ($option->actions as $action) {
                $targetId = (int) $action->target_module_id;

                if ($targetId <= 0 || ! $modules->has($targetId)) {
                    continue;
                }

                if ($action->action_type === PricingAnswerAction::TYPE_SELECT_MODULE) {
                    $selected[$targetId] = true;
                } elseif ($action->action_type === PricingAnswerAction::TYPE_DESELECT_MODULE) {
                    unset($selected[$targetId]);
                }
            }
        }

        return array_map('intval', array_keys($selected));
    }

    /**
     * A question option of a code (used to validate incoming answers).
     */
    public function optionFor(Collection $questions, string $questionCode, string $value): ?PricingQuestionOption
    {
        $question = $questions->firstWhere('code', $questionCode);

        if (! $question) {
            return null;
        }

        return $question->options->firstWhere('value', (string) $value);
    }

    /**
     * Compares the selected bundle modules with the standard plans of the
     * same product by module code; when they match, the ready plan equivalent
     * is reported (each plan owns its own module rows, so codes are the
     * comparable identity). Addon modules (e.g. payroll) break the match:
     * a bundle with addons is no longer equal to a ready plan.
     *
     * @param  array<int, int>  $selectedModuleIds
     */
    public function matchingReadyPlan(Product $product, PricingPlan $bundlePlan, array $selectedModuleIds): ?PricingPlan
    {
        $selectedModules = PricingModule::query()
            ->whereIn('id', array_map('intval', $selectedModuleIds))
            ->where('is_active', true)
            ->get();

        if ($selectedModules->where('category', '!=', PricingPlan::CATEGORY_SYSTEM)->isNotEmpty()) {
            return null;
        }

        $selectedCodes = $selectedModules
            ->map(fn (PricingModule $m) => (string) $m->code)
            ->filter()
            ->sort()
            ->values()
            ->all();

        if ($selectedCodes === []) {
            return null;
        }

        $plans = PricingPlan::query()
            ->where('product_id', $product->id)
            ->where('is_active', true)
            ->where('type', PricingPlan::TYPE_STANDARD)
            ->with('modules')
            ->get();

        foreach ($plans as $plan) {
            if ($plan->id === (int) $bundlePlan->id) {
                continue;
            }

            $codes = $plan->modules
                ->where('is_active', true)
                ->where('category', PricingPlan::CATEGORY_SYSTEM)
                ->map(fn (PricingModule $m) => (string) $m->code)
                ->filter()
                ->sort()
                ->values()
                ->all();

            if ($codes !== [] && $codes === $selectedCodes) {
                return $plan;
            }
        }

        return null;
    }

    /**
     * The default period of a plan (or the one with the given months).
     */
    public function resolvePeriod(PricingPlan $plan, ?int $months = null): ?PricingPeriod
    {
        if ($months !== null) {
            return $plan->periodByMonths($months);
        }

        return $plan->defaultPeriod();
    }
}
