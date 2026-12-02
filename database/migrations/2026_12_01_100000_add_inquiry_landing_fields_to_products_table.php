<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name');
            $table->string('publish_status', 30)->default('published')->after('is_active');
            $table->string('cta_label')->nullable()->after('meta_description');
            $table->string('contact_phone', 40)->nullable()->after('cta_label');
            $table->string('hero_image')->nullable()->after('contact_phone');

            $table->index('publish_status');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['publish_status']);
            $table->dropColumn([
                'name_en',
                'publish_status',
                'cta_label',
                'contact_phone',
                'hero_image',
            ]);
        });
    }
};
