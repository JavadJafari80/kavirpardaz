<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->unsignedInteger('customer_id')->nullable()->constrained('customers')->nullOnDelete()->after('quote_number');
            $table->string('customer_company')->nullable()->after('customer_email');
            $table->string('customer_address')->nullable()->after('customer_company');
            $table->text('terms')->nullable()->after('valid_until');
            $table->string('converted_order_id')->nullable()->constrained('orders')->nullOnDelete()->after('terms');
            $table->index('customer_id');
            $table->index('converted_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['converted_order_id']);
            $table->dropColumn([
                'customer_id', 'customer_company', 'customer_address', 'terms', 'converted_order_id',
            ]);
        });
    }
};
