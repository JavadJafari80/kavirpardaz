<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'tax_rate_id')) {
                $table->foreignId('tax_rate_id')->nullable()->after('base_price')->constrained('tax_rates')->nullOnDelete();
            }
            if (! Schema::hasColumn('products', 'education_subject_type')) {
                $table->string('education_subject_type', 20)->nullable()->after('calculator_type');
            }
            if (! Schema::hasColumn('products', 'education_subject_id')) {
                $table->unsignedBigInteger('education_subject_id')->nullable()->after('education_subject_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'tax_rate_id')) {
                $table->dropConstrainedForeignId('tax_rate_id');
            }
            if (Schema::hasColumn('products', 'education_subject_id')) {
                $table->dropColumn('education_subject_id');
            }
            if (Schema::hasColumn('products', 'education_subject_type')) {
                $table->dropColumn('education_subject_type');
            }
        });
    }
};
