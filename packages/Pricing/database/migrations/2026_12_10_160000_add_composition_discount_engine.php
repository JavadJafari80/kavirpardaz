<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pricing_packages', function (Blueprint $table) {
            if (! Schema::hasColumn('pricing_packages', 'discount_percent')) {
                $table->unsignedTinyInteger('discount_percent')->default(0)->after('name');
            }
        });

        if (! Schema::hasTable('pricing_discount_tiers')) {
            Schema::create('pricing_discount_tiers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pricing_plan_id')->constrained('pricing_plans')->cascadeOnDelete();
                $table->unsignedInteger('min_modules');
                $table->unsignedInteger('max_modules')->nullable();
                $table->unsignedTinyInteger('discount_percent')->default(0);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['pricing_plan_id', 'is_active', 'min_modules'], 'pricing_disc_tiers_plan_active_min_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_discount_tiers');

        Schema::table('pricing_packages', function (Blueprint $table) {
            if (Schema::hasColumn('pricing_packages', 'discount_percent')) {
                $table->dropColumn('discount_percent');
            }
        });
    }
};
