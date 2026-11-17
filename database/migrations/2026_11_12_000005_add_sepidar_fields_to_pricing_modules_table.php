<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pricing_modules', function (Blueprint $table) {
            $table->string('code', 50)->nullable()->after('name');
            $table->json('prerequisite_ids')->nullable()->after('is_required');
            $table->boolean('is_default_selected')->default(false)->after('prerequisite_ids');
            $table->boolean('is_promo_excluded')->default(false)->after('is_default_selected');

            $table->unique(['pricing_plan_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::table('pricing_modules', function (Blueprint $table) {
            $table->dropUnique(['pricing_plan_id', 'code']);
            $table->dropColumn(['code', 'prerequisite_ids', 'is_default_selected', 'is_promo_excluded']);
        });
    }
};
