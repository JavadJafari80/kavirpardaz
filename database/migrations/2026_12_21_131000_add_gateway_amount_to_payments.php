<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'gateway_amount')) {
                $table->unsignedBigInteger('gateway_amount')->nullable()->after('amount');
            }
            if (! Schema::hasColumn('payments', 'source_currency')) {
                $table->string('source_currency', 3)->nullable()->after('currency');
            }
        });

        if (Schema::hasTable('store_payments')) {
            Schema::table('store_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('store_payments', 'gateway_amount')) {
                    $table->unsignedBigInteger('gateway_amount')->nullable()->after('amount');
                }
                if (! Schema::hasColumn('store_payments', 'source_currency')) {
                    $table->string('source_currency', 3)->nullable()->after('currency');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'gateway_amount')) {
                $table->dropColumn('gateway_amount');
            }
            if (Schema::hasColumn('payments', 'source_currency')) {
                $table->dropColumn('source_currency');
            }
        });

        if (Schema::hasTable('store_payments')) {
            Schema::table('store_payments', function (Blueprint $table) {
                if (Schema::hasColumn('store_payments', 'gateway_amount')) {
                    $table->dropColumn('gateway_amount');
                }
                if (Schema::hasColumn('store_payments', 'source_currency')) {
                    $table->dropColumn('source_currency');
                }
            });
        }
    }
};
