<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->string('currency', 20)->default('ریال')->after('description');
            $table->boolean('promo_is_active')->default(false)->after('discount_percent');
            $table->string('promo_label')->nullable()->after('promo_is_active');
            $table->decimal('concurrent_discount_amount', 15, 2)->default(0)->after('concurrent_discount_percent');
            $table->string('concurrent_discount_label')->nullable()->after('concurrent_discount_amount');
            $table->json('concurrent_trigger_module_ids')->nullable()->after('concurrent_discount_label');
        });
    }

    public function down(): void
    {
        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->dropColumn([
                'currency',
                'promo_is_active',
                'promo_label',
                'concurrent_discount_amount',
                'concurrent_discount_label',
                'concurrent_trigger_module_ids',
            ]);
        });
    }
};
