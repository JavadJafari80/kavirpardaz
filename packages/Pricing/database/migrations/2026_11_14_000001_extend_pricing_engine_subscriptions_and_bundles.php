<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends the general pricing engine with:
 *  - subscription periods (6/12 month, free months, per-period discounts)
 *  - recurring vs one-time billing for modules and options
 *  - per-period option price overrides (e.g. extra user price per period)
 *  - plan levels (Dasht version levels) and custom-bundle plan types
 *  - the bundle question engine (questions, answers, auto-selection rules)
 *  - a per-product calculator type so the public page picks the right UI
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('calculator_type', 30)->default('module')->after('price_type')
                ->comment('module | dasht | cloud — which public calculator renders this product');
        });

        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->string('level', 50)->nullable()->after('badge')
                ->comment('Level label for version-based products (e.g. پایه/استاندارد/پیشرفته)');
            $table->string('type', 30)->default('standard')->after('level')
                ->comment('standard | custom_bundle');
        });

        Schema::table('pricing_modules', function (Blueprint $table) {
            $table->string('billing_mode', 20)->default('one_time')->after('price')
                ->comment('one_time | monthly — monthly lines repeat for each billed month of a period');
        });

        Schema::table('pricing_options', function (Blueprint $table) {
            $table->string('billing_mode', 20)->default('one_time')->after('unit_price')
                ->comment('one_time | monthly — monthly lines repeat for each billed month of a period');
        });

        Schema::create('pricing_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_plan_id')->constrained('pricing_plans')->cascadeOnDelete();
            $table->string('name', 50)->comment('e.g. ۶ ماهه / ۱۲ ماهه');
            $table->unsignedInteger('months')->comment('Total subscription months');
            $table->unsignedInteger('free_months')->default(0)->comment('Free months included in the period');
            $table->decimal('discount_percent', 5, 2)->default(0)->comment('Optional percent discount of the period');
            $table->boolean('is_default')->default(false)->comment('Pre-selected period in the UI');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['pricing_plan_id', 'months']);
            $table->index(['pricing_plan_id', 'is_active']);
        });

        Schema::create('pricing_option_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_option_id')->constrained('pricing_options')->cascadeOnDelete();
            $table->foreignId('pricing_period_id')->constrained('pricing_periods')->cascadeOnDelete();
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['pricing_option_id', 'pricing_period_id']);
        });

        Schema::create('pricing_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('code', 60)->comment('Stable key used by answers, e.g. path');
            $table->string('question');
            $table->string('help_text')->nullable();
            $table->string('input_type', 30)->default('single_choice')
                ->comment('single_choice | boolean | user_count');
            $table->json('visibility_rules')->nullable()
                ->comment('Structured rules: [{question, operator, values}], mode any|all');
            $table->string('visibility_mode', 10)->default('any')->comment('any | all');
            $table->unsignedInteger('target_option_id')->nullable()
                ->comment('For user_count questions: the extra-users option of the bundle plan');
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'code']);
            $table->index(['product_id', 'is_active']);
        });

        Schema::create('pricing_question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_question_id')->constrained('pricing_questions')->cascadeOnDelete();
            $table->string('label');
            $table->string('description')->nullable();
            $table->string('value', 60)->comment('Stable answer value, e.g. service / yes / no');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['pricing_question_id', 'value']);
        });

        Schema::create('pricing_answer_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_question_option_id')->constrained('pricing_question_options')->cascadeOnDelete();
            $table->string('action_type', 30)->default('select_module')
                ->comment('select_module | deselect_module');
            $table->foreignId('target_module_id')->nullable()->constrained('pricing_modules')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            // MySQL identifier limit is 64 chars; Laravel's auto name exceeds it.
            $table->index(['pricing_question_option_id', 'action_type'], 'paa_option_action_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_answer_actions');
        Schema::dropIfExists('pricing_question_options');
        Schema::dropIfExists('pricing_questions');
        Schema::dropIfExists('pricing_option_prices');
        Schema::dropIfExists('pricing_periods');
        Schema::table('pricing_options', fn (Blueprint $table) => $table->dropColumn('billing_mode'));
        Schema::table('pricing_modules', fn (Blueprint $table) => $table->dropColumn('billing_mode'));
        Schema::table('pricing_plans', fn (Blueprint $table) => $table->dropColumn(['level', 'type']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('calculator_type'));
    }
};
