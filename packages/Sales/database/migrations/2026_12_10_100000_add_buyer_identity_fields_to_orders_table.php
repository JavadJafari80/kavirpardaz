<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'buyer_type')) {
                $table->string('buyer_type', 20)->nullable()->after('buyer_national_id');
            }
            if (! Schema::hasColumn('orders', 'buyer_company_national_id')) {
                $table->string('buyer_company_national_id', 20)->nullable()->after('buyer_type');
            }
            if (! Schema::hasColumn('orders', 'buyer_address')) {
                $table->text('buyer_address')->nullable()->after('buyer_company_national_id');
            }
            if (! Schema::hasColumn('orders', 'buyer_postal_code')) {
                $table->string('buyer_postal_code', 20)->nullable()->after('buyer_address');
            }
        });

        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'postal_code')) {
                $table->string('postal_code', 20)->nullable()->after('address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['buyer_type', 'buyer_company_national_id', 'buyer_address', 'buyer_postal_code'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'postal_code')) {
                $table->dropColumn('postal_code');
            }
        });
    }
};
