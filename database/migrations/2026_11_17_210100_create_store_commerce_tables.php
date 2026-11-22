<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('address')->nullable();
            $table->timestamps();
        });

        Schema::create('store_inventory_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('store_warehouses')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->foreignId('variation_id')->nullable()->constrained('store_product_variations')->nullOnDelete();
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->unsignedInteger('quantity_reserved')->default(0);
            $table->timestamps();
            $table->unique(['warehouse_id', 'product_id', 'variation_id'], 'store_stock_unique');
        });

        Schema::create('store_inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('store_warehouses')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->foreignId('variation_id')->nullable()->constrained('store_product_variations')->nullOnDelete();
            $table->string('movement_type', 40);
            $table->integer('quantity_delta');
            $table->unsignedInteger('quantity_after')->default(0);
            $table->nullableMorphs('reference');
            $table->string('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('store_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('full_name');
            $table->string('mobile', 20)->index();
            $table->string('email')->nullable();
            $table->string('company')->nullable();
            $table->string('national_id', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('store_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('tracking_code', 64)->unique();
            $table->foreignId('store_customer_id')->nullable()->constrained('store_customers')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 40)->default('pending_payment');
            $table->string('payment_status', 40)->default('unpaid');
            $table->string('fulfillment_status', 40)->default('pending');
            $table->string('inventory_commit_status', 30)->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('shipping_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('buyer_name');
            $table->string('buyer_mobile', 20);
            $table->string('buyer_company')->nullable();
            $table->string('buyer_national_id', 20)->nullable();
            $table->string('coupon_code')->nullable();
            $table->json('snapshot')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['payment_status', 'status']);
            $table->index(['buyer_mobile']);
        });

        Schema::create('store_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_order_id')->constrained('store_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('store_products')->nullOnDelete();
            $table->foreignId('variation_id')->nullable()->constrained('store_product_variations')->nullOnDelete();
            $table->string('product_name_snapshot');
            $table->string('sku_snapshot')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('store_payments', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_reference')->unique();
            $table->foreignId('store_order_id')->constrained('store_orders')->cascadeOnDelete();
            $table->foreignId('store_customer_id')->nullable()->constrained('store_customers')->nullOnDelete();
            $table->string('gateway', 50)->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 20)->default('تومان');
            $table->string('status', 30)->default('pending');
            $table->string('gateway_transaction_id')->nullable();
            $table->string('gateway_response_code')->nullable();
            $table->text('gateway_response')->nullable();
            $table->json('verify_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['store_order_id', 'status']);
        });

        Schema::create('store_stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_order_id')->constrained('store_orders')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('store_warehouses')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->foreignId('variation_id')->nullable()->constrained('store_product_variations')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status', 30)->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
            $table->index(['store_order_id', 'status']);
        });

        Schema::create('store_carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('guest_token', 64)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
        });

        Schema::create('store_cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('store_carts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->foreignId('variation_id')->nullable()->constrained('store_product_variations')->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('display_unit_price', 15, 2)->default(0);
            $table->timestamps();
            $table->unique(['cart_id', 'product_id', 'variation_id'], 'store_cart_item_unique');
        });

        Schema::create('store_shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 50)->unique();
            $table->string('type', 30)->default('courier');
            $table->decimal('base_price', 15, 2)->default(0);
            $table->decimal('price_per_kg', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('store_customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('store_customer_id')->nullable()->constrained('store_customers')->nullOnDelete();
            $table->string('title')->nullable();
            $table->string('full_name');
            $table->string('mobile', 20);
            $table->string('province')->nullable();
            $table->string('city')->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->text('address_line');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('store_order_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_order_id')->constrained('store_orders')->cascadeOnDelete();
            $table->foreignId('shipping_method_id')->nullable()->constrained('store_shipping_methods')->nullOnDelete();
            $table->string('status', 30)->default('pending');
            $table->string('tracking_code')->nullable();
            $table->decimal('shipping_amount', 15, 2)->default(0);
            $table->json('address_snapshot')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('store_order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_order_id')->constrained('store_orders')->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('store_coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type', 20)->default('percent');
            $table->decimal('value', 15, 2);
            $table->decimal('min_order_amount', 15, 2)->nullable();
            $table->decimal('max_discount_amount', 15, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('store_product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->index(['product_id', 'status']);
        });

        Schema::create('store_wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });

        Schema::create('store_product_comparisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('guest_token', 64)->nullable();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'guest_token']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_product_comparisons');
        Schema::dropIfExists('store_wishlists');
        Schema::dropIfExists('store_product_reviews');
        Schema::dropIfExists('store_coupons');
        Schema::dropIfExists('store_order_status_histories');
        Schema::dropIfExists('store_order_shipments');
        Schema::dropIfExists('store_customer_addresses');
        Schema::dropIfExists('store_shipping_methods');
        Schema::dropIfExists('store_cart_items');
        Schema::dropIfExists('store_carts');
        Schema::dropIfExists('store_stock_reservations');
        Schema::dropIfExists('store_payments');
        Schema::dropIfExists('store_order_items');
        Schema::dropIfExists('store_orders');
        Schema::dropIfExists('store_customers');
        Schema::dropIfExists('store_inventory_movements');
        Schema::dropIfExists('store_inventory_stocks');
        Schema::dropIfExists('store_warehouses');
    }
};