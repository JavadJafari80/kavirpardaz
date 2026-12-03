<?php

namespace Packages\Pricing\Http\Livewire\Admin;

use Packages\Pricing\Models\PricingAnswerAction;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingOption;
use Packages\Pricing\Models\PricingPlan;
use Packages\Pricing\Models\PricingQuestion;
use Packages\Pricing\Models\PricingQuestionOption;
use Packages\Catalog\Models\Product;
use App\Services\ActivityLogger;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Admin manager for the bundle question engine: questions, answer options
 * and the structured auto-selection rules that map answers to modules of the
 * product's custom-bundle plan.
 */
class BundleQuestionManager extends Component
{
    public $products = [];

    public ?int $productId = null;

    public $questions = [];

    public ?int $bundlePlanId = null;

    // Question form
    public bool $showQuestionForm = false;

    public ?int $editingQuestionId = null;

    public string $questionCode = '';

    public string $questionText = '';

    public string $questionHelp = '';

    public string $questionInputType = PricingQuestion::TYPE_SINGLE_CHOICE;

    public bool $questionIsRequired = true;

    public bool $questionIsActive = true;

    public int $questionSortOrder = 0;

    /** Visibility rules built in the form: [['question' => code, 'operator' => in|not_in, 'values' => [...]]]. */
    public array $visibilityRules = [];

    public string $visibilityMode = 'any';

    public ?int $targetOptionId = null;

    // Option form
    public bool $showOptionForm = false;

    public ?int $editingOptionId = null;

    public ?int $optionQuestionId = null;

    public string $optionLabel = '';

    public string $optionDescription = '';

    public string $optionValue = '';

    public bool $optionIsActive = true;

    public int $optionSortOrder = 0;

    /** Auto-selection rules of the option: [['action_type' => ..., 'target_module_id' => ...]]. */
    public array $optionActions = [];

    public function mount(): void
    {
        $this->products = Product::query()
            ->active()
            ->whereHas('questions')
            ->orderBy('name')
            ->get();

        $this->questions = collect();

        if ($this->products->isNotEmpty()) {
            $this->productId = (int) $this->products->first()->id;
            $this->loadQuestions();
        }
    }

    public function updatedProductId(): void
    {
        $this->loadQuestions();
    }

    public function loadQuestions(): void
    {
        $this->questions = $this->productId
            ? PricingQuestion::query()
                ->where('product_id', $this->productId)
                ->with([
                    'options' => fn ($q) => $q->with(['actions.targetModule'])->ordered(),
                ])
                ->ordered()
                ->get()
            : collect();

        $bundlePlan = $this->productId
            ? PricingPlan::query()->where('product_id', $this->productId)->where('type', PricingPlan::TYPE_CUSTOM_BUNDLE)->first()
            : null;

        $this->bundlePlanId = $bundlePlan?->id;
    }

    public function getBundlePlanModulesProperty(): Collection
    {
        return $this->bundlePlanId
            ? PricingModule::where('pricing_plan_id', $this->bundlePlanId)->where('is_active', true)->orderBy('sort_order')->get()
            : collect();
    }

    public function getUsersOptionsProperty(): Collection
    {
        return $this->bundlePlanId
            ? PricingOption::where('pricing_plan_id', $this->bundlePlanId)->where('is_active', true)->orderBy('sort_order')->get()
            : collect();
    }

    // ------------------------------------------------------------------
    // Questions
    // ------------------------------------------------------------------

    public function openQuestionForm(?int $questionId = null): void
    {
        $this->resetValidation();
        $this->editingQuestionId = $questionId;
        $this->showQuestionForm = true;
        $this->visibilityRules = [];

        if ($questionId) {
            $question = $this->productQuestionQuery()->findOrFail($questionId);
            $this->questionCode = $question->code;
            $this->questionText = $question->question;
            $this->questionHelp = $question->help_text ?? '';
            $this->questionInputType = $question->input_type;
            $this->questionIsRequired = (bool) $question->is_required;
            $this->questionIsActive = (bool) $question->is_active;
            $this->questionSortOrder = (int) $question->sort_order;
            $this->visibilityRules = $question->visibilityRuleSet();
            $this->visibilityMode = $question->visibility_mode ?: 'any';
            $this->targetOptionId = $question->target_option_id;
        } else {
            $this->reset([
                'questionCode', 'questionText', 'questionHelp', 'questionSortOrder', 'targetOptionId',
            ]);
            $this->questionInputType = PricingQuestion::TYPE_SINGLE_CHOICE;
            $this->questionIsRequired = true;
            $this->questionIsActive = true;
            $this->visibilityMode = 'any';
        }

        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeQuestionForm(): void
    {
        $this->showQuestionForm = false;
        $this->editingQuestionId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function addVisibilityRule(): void
    {
        $this->visibilityRules[] = ['question' => '', 'operator' => 'in', 'values' => []];
    }

    public function removeVisibilityRule(int $index): void
    {
        unset($this->visibilityRules[$index]);
        $this->visibilityRules = array_values($this->visibilityRules);
    }

    public function saveQuestion(): void
    {
        $this->validate([
            'questionCode' => [
                'required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('pricing_questions', 'code')
                    ->where(fn ($query) => $query->where('product_id', $this->productId))
                    ->ignore($this->editingQuestionId),
            ],
            'questionText' => 'required|string|max:255',
            'questionHelp' => 'nullable|string|max:255',
            'questionInputType' => 'required|in:'.implode(',', array_keys(PricingQuestion::TYPES)),
            'visibilityMode' => 'required|in:any,all',
            'targetOptionId' => 'nullable|exists:pricing_options,id',
        ]);

        if (! $this->productId) {
            return;
        }

        $rules = [];

        foreach ($this->visibilityRules as $rule) {
            $questionCode = trim((string) ($rule['question'] ?? ''));
            $values = array_values(array_filter(array_map(
                fn ($value) => trim((string) $value),
                (array) ($rule['values'] ?? [])
            )));

            if ($questionCode === '' || $values === []) {
                continue;
            }

            $rules[] = [
                'question' => $questionCode,
                'operator' => ($rule['operator'] ?? 'in') === 'not_in' ? 'not_in' : 'in',
                'values' => $values,
            ];
        }

        $payload = [
            'product_id' => $this->productId,
            'code' => $this->questionCode,
            'question' => $this->questionText,
            'help_text' => $this->questionHelp ?: null,
            'input_type' => $this->questionInputType,
            'visibility_rules' => $rules,
            'visibility_mode' => $this->visibilityMode,
            'target_option_id' => $this->questionInputType === PricingQuestion::TYPE_USER_COUNT ? $this->targetOptionId : null,
            'is_required' => $this->questionIsRequired,
            'is_active' => $this->questionIsActive,
            'sort_order' => $this->questionSortOrder,
        ];

        try {
            if ($this->editingQuestionId) {
                $this->productQuestionQuery()->findOrFail($this->editingQuestionId)->update($payload);
                session()->flash('success', 'سؤال بروزرسانی شد.');
            } else {
                PricingQuestion::create($payload);
                session()->flash('success', 'سؤال جدید ایجاد شد. حالا گزینه‌های پاسخ را اضافه کنید.');
            }

            ActivityLogger::log('update', 'مدیریت سؤالات بسته اختصاصی: '.$this->questionText, 'pricing');
            $this->closeQuestionForm();
            $this->loadQuestions();
        } catch (\Throwable) {
            session()->flash('error', 'خطا در ذخیره سؤال.');
        }
    }

    public function toggleQuestion(int $questionId): void
    {
        $question = $this->productQuestionQuery()->findOrFail($questionId);
        $question->update(['is_active' => ! $question->is_active]);
        session()->flash('success', 'وضعیت سؤال تغییر کرد.');
        $this->loadQuestions();
    }

    public function deleteQuestion(int $questionId): void
    {
        $this->productQuestionQuery()->findOrFail($questionId)->delete();
        session()->flash('success', 'سؤال و گزینه‌های آن حذف شد.');
        $this->loadQuestions();
    }

    // ------------------------------------------------------------------
    // Answer options + auto-selection rules
    // ------------------------------------------------------------------

    public function openOptionForm(int $questionId, ?int $optionId = null): void
    {
        $this->resetValidation();
        $this->optionQuestionId = $questionId;
        $this->editingOptionId = $optionId;
        $this->showOptionForm = true;
        $this->optionActions = [];

        $question = $this->productQuestionQuery()->findOrFail($questionId);

        if ($optionId) {
            $option = PricingQuestionOption::where('pricing_question_id', $questionId)->findOrFail($optionId);
            $this->optionLabel = $option->label;
            $this->optionDescription = $option->description ?? '';
            $this->optionValue = $option->value;
            $this->optionIsActive = (bool) $option->is_active;
            $this->optionSortOrder = (int) $option->sort_order;

            foreach ($option->actions as $action) {
                $this->optionActions[] = [
                    'action_type' => $action->action_type,
                    'target_module_id' => (string) $action->target_module_id,
                ];
            }
        } else {
            $this->reset(['optionLabel', 'optionDescription', 'optionValue', 'optionSortOrder']);
            $this->optionIsActive = true;

            if ($question->input_type === PricingQuestion::TYPE_BOOLEAN) {
                $this->optionLabel = 'بله';
                $this->optionValue = 'yes';
            }
        }

        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeOptionForm(): void
    {
        $this->showOptionForm = false;
        $this->editingOptionId = null;
        $this->optionQuestionId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function addOptionAction(): void
    {
        $this->optionActions[] = ['action_type' => PricingAnswerAction::TYPE_SELECT_MODULE, 'target_module_id' => ''];
    }

    public function removeOptionAction(int $index): void
    {
        unset($this->optionActions[$index]);
        $this->optionActions = array_values($this->optionActions);
    }

    public function saveOption(): void
    {
        $this->validate([
            'optionLabel' => 'required|string|max:120',
            'optionValue' => [
                'required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('pricing_question_options', 'value')
                    ->where(fn ($query) => $query->where('pricing_question_id', $this->optionQuestionId))
                    ->ignore($this->editingOptionId),
            ],
        ]);

        if (! $this->optionQuestionId) {
            return;
        }

        $validModuleIds = $this->bundlePlanModules->pluck('id')->map(fn ($id) => (int) $id)->all();

        $payload = [
            'pricing_question_id' => $this->optionQuestionId,
            'label' => $this->optionLabel,
            'description' => $this->optionDescription ?: null,
            'value' => $this->optionValue,
            'is_active' => $this->optionIsActive,
            'sort_order' => $this->optionSortOrder,
        ];

        try {
            if ($this->editingOptionId) {
                $option = PricingQuestionOption::where('pricing_question_id', $this->optionQuestionId)
                    ->findOrFail($this->editingOptionId);
                $option->update($payload);
            } else {
                $option = PricingQuestionOption::create($payload);
            }

            $sort = 1;

            foreach ($this->optionActions as $action) {
                $targetId = (int) ($action['target_module_id'] ?? 0);
                $actionType = $action['action_type'] ?? PricingAnswerAction::TYPE_SELECT_MODULE;

                if (! in_array($actionType, [PricingAnswerAction::TYPE_SELECT_MODULE, PricingAnswerAction::TYPE_DESELECT_MODULE], true)) {
                    continue;
                }

                if ($targetId > 0 && in_array($targetId, $validModuleIds, true)) {
                    $option->actions()->updateOrCreate(
                        [
                            'action_type' => $actionType,
                            'target_module_id' => $targetId,
                        ],
                        ['sort_order' => $sort++]
                    );
                }
            }

            // Remove rules that no longer exist in the form.
            $kept = collect($this->optionActions)
                ->filter(fn ($action) => (int) ($action['target_module_id'] ?? 0) > 0)
                ->map(fn ($action) => $action['action_type'].':'.$action['target_module_id'])
                ->all();

            $option->actions()->get()->each(function (PricingAnswerAction $action) use ($kept) {
                $key = $action->action_type.':'.$action->target_module_id;

                if (! in_array($key, $kept, true)) {
                    $action->delete();
                }
            });

            session()->flash('success', $this->editingOptionId ? 'گزینه پاسخ بروزرسانی شد.' : 'گزینه پاسخ ایجاد شد.');
            $this->closeOptionForm();
            $this->loadQuestions();
        } catch (\Throwable) {
            session()->flash('error', 'خطا در ذخیره گزینه پاسخ.');
        }
    }

    public function deleteOption(int $optionId): void
    {
        PricingQuestionOption::findOrFail($optionId)->delete();
        session()->flash('success', 'گزینه پاسخ حذف شد.');
        $this->loadQuestions();
    }

    private function productQuestionQuery()
    {
        return PricingQuestion::where('product_id', $this->productId);
    }

    public function render()
    {
        return view('livewire.admin.catalog.bundle-question-manager', [
            'questionTypes' => PricingQuestion::TYPES,
            'actionTypes' => PricingAnswerAction::TYPES,
        ])->layout('admin.layouts.master');
    }
}
