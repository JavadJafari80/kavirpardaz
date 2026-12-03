<?php

namespace Tests\Feature\Catalog;

use Packages\Pricing\Models\PricingAnswerAction;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingPlan;
use Packages\Pricing\Models\PricingQuestion;
use Packages\Pricing\Models\PricingQuestionOption;
use Packages\Catalog\Models\Product;
use Packages\Pricing\Services\BundleQuestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BundleQuestionsTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private \Packages\Pricing\Models\PricingPlan $bundlePlan;

    private array $moduleIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سپیدار ابری تست',
            'slug' => 'cloud-bundle-test-'.uniqid(),
            'calculator_type' => Product::CALCULATOR_CLOUD,
            'is_active' => true,
        ]);

        $this->bundlePlan = PricingPlan::create([
            'product_id' => $this->product->id,
            'name' => 'بسته اختصاصی',
            'slug' => 'bundle-plan-'.uniqid(),
            'type' => PricingPlan::TYPE_CUSTOM_BUNDLE,
            'currency' => 'تومان',
            'is_active' => true,
        ]);

        foreach (['accounting' => 1000000, 'cash' => 2000000, 'warehouse' => 2200000, 'sales' => 2900000, 'tax' => 1300000, 'payroll' => 2200000] as $code => $price) {
            $this->moduleIds[$code] = (int) PricingModule::create([
                'pricing_plan_id' => $this->bundlePlan->id,
                'name' => $code,
                'code' => $code,
                'category' => $code === 'payroll' ? PricingPlan::CATEGORY_ADDON : PricingPlan::CATEGORY_SYSTEM,
                'price' => $price,
                'billing_mode' => 'monthly',
                'is_required' => $code === 'accounting',
                'is_default_selected' => $code === 'accounting',
                'is_active' => true,
            ])->id;
        }

        // cash requires accounting; sales requires cash or warehouse; tax requires sales.
        PricingModule::whereKey($this->moduleIds['cash'])->update([
            'prerequisite_ids' => [[$this->moduleIds['accounting']]],
        ]);
        PricingModule::whereKey($this->moduleIds['sales'])->update([
            'prerequisite_ids' => [[$this->moduleIds['cash']], [$this->moduleIds['warehouse']]],
        ]);
        PricingModule::whereKey($this->moduleIds['tax'])->update([
            'prerequisite_ids' => [[$this->moduleIds['sales']]],
        ]);
    }

    private function makeQuestion(string $code, array $options, ?array $visibility = null, string $inputType = PricingQuestion::TYPE_SINGLE_CHOICE): PricingQuestion
    {
        $question = PricingQuestion::create([
            'product_id' => $this->product->id,
            'code' => $code,
            'question' => $code,
            'input_type' => $inputType,
            'visibility_rules' => $visibility,
            'visibility_mode' => 'any',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        foreach ($options as $value => $actions) {
            $option = PricingQuestionOption::create([
                'pricing_question_id' => $question->id,
                'label' => $value,
                'value' => $value,
                'is_active' => true,
                'sort_order' => 0,
            ]);

            foreach ($actions as $actionType => $targetCodes) {
                foreach ((array) $targetCodes as $targetCode) {
                    PricingAnswerAction::create([
                        'pricing_question_option_id' => $option->id,
                        'action_type' => $actionType,
                        'target_module_id' => $this->moduleIds[$targetCode],
                        'sort_order' => 0,
                    ]);
                }
            }
        }

        return $question;
    }

    private function service(): BundleQuestionService
    {
        return app(BundleQuestionService::class);
    }

    public function test_base_module_is_always_selected(): void
    {
        $questions = collect();

        $selected = $this->service()->resolveModuleIds($this->makePlan(), $questions, []);

        $this->assertSame([$this->moduleIds['accounting']], $selected);
    }

    private function makePlan(): \Packages\Pricing\Models\PricingPlan
    {
        return $this->bundlePlan;
    }

    public function test_answer_actions_select_modules(): void
    {
        $plan = $this->makePlan();

        $this->makeQuestion('path', [
            'service' => [
                PricingAnswerAction::TYPE_SELECT_MODULE => ['cash', 'sales'],
            ],
            'base' => [],
        ]);

        $questions = $this->service()->activeQuestions($this->product);
        $selected = $this->service()->resolveModuleIds($plan, $questions, ['path' => 'service']);

        $this->assertEqualsCanonicalizing([
            $this->moduleIds['accounting'],
            $this->moduleIds['cash'],
            $this->moduleIds['sales'],
        ], $selected);
    }

    public function test_deselect_action_removes_modules(): void
    {
        $plan = $this->makePlan();

        $this->makeQuestion('path', [
            'sales' => [PricingAnswerAction::TYPE_SELECT_MODULE => ['cash']],
        ]);
        $this->makeQuestion('cash-wanted', [
            'yes' => [PricingAnswerAction::TYPE_SELECT_MODULE => ['cash']],
            'no' => [PricingAnswerAction::TYPE_DESELECT_MODULE => ['cash']],
        ]);

        $questions = $this->service()->activeQuestions($this->product);
        $selected = $this->service()->resolveModuleIds($plan, $questions, [
            'path' => 'sales',
            'cash-wanted' => 'no',
        ]);

        // The deselect action removes cash even though path selected it.
        $this->assertEqualsCanonicalizing([
            $this->moduleIds['accounting'],
        ], $selected);
    }

    public function test_invisible_question_answers_are_ignored(): void
    {
        $plan = $this->makePlan();

        $this->makeQuestion('path', [
            'service' => [PricingAnswerAction::TYPE_SELECT_MODULE => ['cash']],
        ]);

        $this->makeQuestion('tax', [
            'yes' => [PricingAnswerAction::TYPE_SELECT_MODULE => ['tax']],
        ], [
            ['question' => 'path', 'operator' => 'in', 'values' => ['service']],
        ]);

        $questions = $this->service()->activeQuestions($this->product);

        // tax answered although invisible (path unanswered) → ignored.
        $selected = $this->service()->resolveModuleIds($plan, $questions, ['tax' => 'yes']);
        $this->assertSame([$this->moduleIds['accounting']], $selected);

        // now visible
        $selected = $this->service()->resolveModuleIds($plan, $questions, [
            'path' => 'service',
            'tax' => 'yes',
        ]);
        $this->assertEqualsCanonicalizing([
            $this->moduleIds['accounting'],
            $this->moduleIds['cash'],
            $this->moduleIds['tax'],
        ], $selected);
    }

    public function test_visibility_rules_drive_question_flow(): void
    {
        $this->makeQuestion('path', [
            'trade' => [],
            'base' => [],
        ]);

        $this->makeQuestion('invoice', [
            'sale' => [],
        ], [
            ['question' => 'path', 'operator' => 'in', 'values' => ['trade']],
        ]);

        $questions = $this->service()->activeQuestions($this->product);
        $service = $this->service();

        $this->assertSame(['path'], $service->visibleQuestionCodes($questions, []));
        $this->assertSame(['path'], $service->visibleQuestionCodes($questions, ['path' => 'base']));
        $this->assertEqualsCanonicalizing(
            ['path', 'invoice'],
            $service->visibleQuestionCodes($questions, ['path' => 'trade'])
        );
    }

    public function test_dependent_questions_are_reported_for_reset(): void
    {
        $this->makeQuestion('path', ['trade' => []]);
        $this->makeQuestion('invoice', ['sale' => []], [
            ['question' => 'path', 'operator' => 'in', 'values' => ['trade']],
        ]);
        $this->makeQuestion('tax', ['yes' => []], [
            ['question' => 'invoice', 'operator' => 'in', 'values' => ['sale']],
        ]);

        $dependents = $this->service()->dependentQuestionCodes(
            $this->service()->activeQuestions($this->product),
            'path'
        );

        // tax only references "invoice" in its visibility rules, so changing
        // path only invalidates invoice (transitively tax is cleared via
        // invoice's own dependents in the UI).
        $this->assertEqualsCanonicalizing(['invoice'], $dependents);
    }

    public function test_matching_ready_plan_compares_module_codes(): void
    {
        $plan = $this->makePlan();

        // A ready plan with its own module rows for the same product.
        $readyPlan = \Packages\Pricing\Models\PricingPlan::create([
            'product_id' => $this->product->id,
            'name' => 'پلن آماده',
            'slug' => 'ready-plan-'.uniqid(),
            'type' => \Packages\Pricing\Models\PricingPlan::TYPE_STANDARD,
            'currency' => 'تومان',
            'is_active' => true,
        ]);

        foreach (['accounting', 'cash', 'warehouse', 'sales', 'tax'] as $code) {
            PricingModule::create([
                'pricing_plan_id' => $readyPlan->id,
                'name' => $code,
                'code' => $code,
                'category' => PricingPlan::CATEGORY_SYSTEM,
                'price' => 1000000,
                'billing_mode' => 'monthly',
                'is_required' => true,
                'is_active' => true,
            ]);
        }

        $selected = [$this->moduleIds['accounting'], $this->moduleIds['cash'], $this->moduleIds['warehouse'], $this->moduleIds['sales'], $this->moduleIds['tax']];
        $match = $this->service()->matchingReadyPlan($this->product, $plan, $selected);

        $this->assertNotNull($match);
        $this->assertSame($readyPlan->id, $match->id);

        // Adding payroll breaks the match.
        $noMatch = $this->service()->matchingReadyPlan(
            $this->product,
            $plan,
            array_merge($selected, [$this->moduleIds['payroll']])
        );
        $this->assertNull($noMatch);
    }

    public function test_unknown_answer_values_are_ignored(): void
    {
        $plan = $this->makePlan();
        $this->makeQuestion('path', ['service' => [PricingAnswerAction::TYPE_SELECT_MODULE => ['cash']]]);

        $questions = $this->service()->activeQuestions($this->product);
        $selected = $this->service()->resolveModuleIds($plan, $questions, ['path' => 'hacked']);

        $this->assertSame([$this->moduleIds['accounting']], $selected);
    }
}
