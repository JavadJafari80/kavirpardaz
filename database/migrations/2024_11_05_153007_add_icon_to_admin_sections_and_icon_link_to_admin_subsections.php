<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('admin_sections', function (Blueprint $table) {
            $table->string('icon')->nullable()->after('name');
        });

        Schema::table('admin_subsections', function (Blueprint $table) {
            $table->string('icon')->nullable()->after('name');
            $table->string('link')->nullable()->after('icon');
        });
    }

    public function down()
    {
        Schema::table('admin_sections', function (Blueprint $table) {
            $table->dropColumn('icon');
        });

        Schema::table('admin_subsections', function (Blueprint $table) {
            $table->dropColumn(['icon', 'link']);
        });
    }
};
