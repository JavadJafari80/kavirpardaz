<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_plan_id')->constrained('pricing_plans')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit_label')->default('عدد');
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->unsignedInteger('min_quantity')->default(0);
            $table->unsignedInteger('max_quantity')->default(100);
            $table->unsignedInteger('default_quantity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['pricing_plan_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_options');
    }
};
