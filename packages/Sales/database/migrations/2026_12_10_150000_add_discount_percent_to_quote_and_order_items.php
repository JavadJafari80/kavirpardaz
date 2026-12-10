<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quote_items', function (Blueprint $table) {
            if (! Schema::hasColumn('quote_items', 'discount_percent')) {
                $table->unsignedTinyInteger('discount_percent')->default(0)->after('unit_price');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'discount_percent')) {
                $table->unsignedTinyInteger('discount_percent')->default(0)->after('unit_price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quote_items', function (Blueprint $table) {
            if (Schema::hasColumn('quote_items', 'discount_percent')) {
                $table->dropColumn('discount_percent');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'discount_percent')) {
                $table->dropColumn('discount_percent');
            }
        });
    }
};
