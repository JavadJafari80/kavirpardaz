<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Products and categories feed the public mega menu directly from the
 * catalog, so the admin controls menu visibility, display title and order
 * with the same structures already managed in the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('menu_title', 120)->nullable()->after('name')
                ->comment('Display title in the public mega menu (falls back to name)');
            $table->boolean('show_in_menu')->default(true)->after('menu_title')
                ->comment('Whether the product appears in the public mega menu');
        });

        Schema::table('product_categories', function (Blueprint $table) {
            $table->string('menu_title', 120)->nullable()->after('name')
                ->comment('Mega menu column title (falls back to name)');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['menu_title', 'show_in_menu']));
        Schema::table('product_categories', fn (Blueprint $table) => $table->dropColumn('menu_title'));
    }
};
