<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Checkout additions to the existing CRM order/payment structures:
 *  - orders get a buyer snapshot, the pricing snapshot, a tracking code for
 *    guest access, an optional auth-user link and a paid_at timestamp
 *  - payments get the gateway transaction id and the verification payload
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('customer_id')
                ->constrained('users')->nullOnDelete()
                ->comment('Buying account (null for guest checkout)');
            $table->string('tracking_code', 32)->nullable()->unique()->after('order_number')
                ->comment('Unguessable customer-facing tracking code');
            $table->string('source', 30)->default('checkout')->after('quote_id')
                ->comment('checkout | quote | manual');
            $table->string('buyer_name')->nullable()->after('source');
            $table->string('buyer_mobile', 20)->nullable()->after('buyer_name');
            $table->string('buyer_company')->nullable()->after('buyer_mobile');
            $table->string('buyer_national_id', 30)->nullable()->after('buyer_company');
            $table->json('snapshot')->nullable()->after('buyer_national_id')
                ->comment('Immutable selection snapshot: plan, period, modules, options, currency');
            $table->timestamp('paid_at')->nullable()->after('paid_amount');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway_transaction_id')->nullable()->after('gateway_response_code')
                ->comment('Transaction id assigned by the gateway (verify result)');
            $table->json('verify_response')->nullable()->after('gateway_transaction_id')
                ->comment('Stored gateway verification result');
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['gateway_transaction_id', 'verify_response']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn([
            'user_id', 'tracking_code', 'source', 'buyer_name', 'buyer_mobile', 'buyer_company', 'buyer_national_id', 'snapshot', 'paid_at',
        ]));
    }
};
