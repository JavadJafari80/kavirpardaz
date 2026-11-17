<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pricing_modules', function (Blueprint $table) {
            $table->json('disabled_by_module_ids')->nullable()->after('prerequisite_ids');
        });
    }

    public function down(): void
    {
        Schema::table('pricing_modules', function (Blueprint $table) {
            $table->dropColumn('disabled_by_module_ids');
        });
    }
};
