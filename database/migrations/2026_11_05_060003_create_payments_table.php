<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_reference')->unique()->comment('gateway reference / order id');
            $table->unsignedInteger('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedInteger('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('gateway')->default('sadad');
            $table->decimal('amount', 15, 2);
            $table->string('currency')->default('IRR');
            $table->string('status')->default('pending')->comment('pending, success, failed, cancelled, refunded');
            $table->string('gateway_response_code')->nullable();
            $table->text('gateway_response')->nullable()->comment('raw gateway callback payload');
            $table->string('callback_signature')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index('transaction_reference');
            $table->index('order_id');
            $table->index('customer_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
