<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pricing_options', function (Blueprint $table) {
            $table->string('type', 30)->default('fixed')->after('description');
            $table->foreignId('required_module_id')
                ->nullable()
                ->after('type')
                ->constrained('pricing_modules')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pricing_options', function (Blueprint $table) {
            $table->dropConstrainedForeignId('required_module_id');
            $table->dropColumn('type');
        });
    }
};
