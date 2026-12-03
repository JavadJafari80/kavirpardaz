<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_plan_id')->constrained('pricing_plans')->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['pricing_plan_id', 'is_active', 'sort_order']);
        });

        Schema::create('pricing_package_module', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_package_id')->constrained('pricing_packages')->cascadeOnDelete();
            $table->foreignId('pricing_module_id')->constrained('pricing_modules')->cascadeOnDelete();

            $table->unique(['pricing_package_id', 'pricing_module_id'], 'pricing_package_module_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_package_module');
        Schema::dropIfExists('pricing_packages');
    }
};
