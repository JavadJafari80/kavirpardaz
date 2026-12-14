<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_inventory_movements', function (Blueprint $table) {
            $table->unsignedInteger('quantity_before')->nullable()->after('quantity_delta');
        });
    }

    public function down(): void
    {
        Schema::table('store_inventory_movements', function (Blueprint $table) {
            $table->dropColumn('quantity_before');
        });
    }
};
