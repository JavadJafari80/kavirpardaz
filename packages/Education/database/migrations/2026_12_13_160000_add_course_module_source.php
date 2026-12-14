<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_courses', function (Blueprint $table) {
            $table->string('module_source', 40)->default('manual')->after('slug');
        });

        Schema::table('edu_modules', function (Blueprint $table) {
            $table->foreignId('catalog_product_id')
                ->nullable()
                ->after('course_id')
                ->constrained('products')
                ->nullOnDelete();
            $table->unique(['course_id', 'catalog_product_id']);
        });

        $sources = [
            'amoozesh-sepidar' => 'sepidar_pricing',
            'amoozesh-dasht' => 'dasht_edition',
            'amoozesh-sepidar-abri' => 'manual',
            'amoozesh-rahkaran' => 'manual',
        ];
        foreach ($sources as $slug => $source) {
            DB::table('edu_courses')->where('slug', $slug)->update(['module_source' => $source]);
        }
    }

    public function down(): void
    {
        Schema::table('edu_modules', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'catalog_product_id']);
            $table->dropConstrainedForeignId('catalog_product_id');
        });
        Schema::table('edu_courses', function (Blueprint $table) {
            $table->dropColumn('module_source');
        });
    }
};
