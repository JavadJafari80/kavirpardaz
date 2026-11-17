<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_number')->unique()->after('id');
            $table->unsignedInteger('customer_id')->constrained('customers')->after('order_number');
            $table->unsignedInteger('assigned_user_id')->nullable()->constrained('users')->nullOnDelete()->after('customer_id');
            $table->unsignedInteger('quote_id')->nullable()->constrained('quotes')->nullOnDelete()->comment('source quotation')->after('assigned_user_id');
            $table->string('status')->default('pending_payment')->comment('pending_payment, payment_processing, paid, processing, completed, cancelled, refunded')->after('quote_id');
            $table->string('payment_status')->default('unpaid')->comment('unpaid, processing, paid, failed, refunded')->after('status');
            $table->string('fulfillment_status')->default('pending')->comment('pending, processing, completed, cancelled')->after('payment_status');
            $table->decimal('subtotal', 15, 2)->default(0)->after('fulfillment_status');
            $table->decimal('discount_amount', 15, 2)->default(0)->after('subtotal');
            $table->decimal('tax_amount', 15, 2)->default(0)->after('discount_amount');
            $table->decimal('total_amount', 15, 2)->default(0)->after('tax_amount');
            $table->decimal('paid_amount', 15, 2)->default(0)->after('total_amount');
            $table->text('internal_notes')->nullable()->after('paid_amount');
            $table->text('terms')->nullable()->after('internal_notes');
            $table->softDeletes()->after('terms');

            $table->index('order_number');
            $table->index('customer_id');
            $table->index('status');
            $table->index('payment_status');
            $table->index('assigned_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['order_number']);
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['payment_status']);
            $table->dropIndex(['assigned_user_id']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'order_number', 'customer_id', 'assigned_user_id', 'quote_id', 'status', 'payment_status',
                'fulfillment_status', 'subtotal', 'discount_amount', 'tax_amount', 'total_amount', 'paid_amount',
                'internal_notes', 'terms',
            ]);
        });
    }
};
