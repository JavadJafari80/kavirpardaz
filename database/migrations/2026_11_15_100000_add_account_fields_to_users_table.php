<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * پنل کاربری — فیلدهای تکمیلی پروفایل مشتری
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('last_name')->nullable()->after('name');
            $table->string('company_name')->nullable()->after('phone');
            $table->string('national_id', 20)->nullable()->after('company_name');
            $table->string('city')->nullable()->after('national_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['last_name', 'company_name', 'national_id', 'city']);
        });
    }
};
