<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hw_warehouses')) {
            Schema::create('hw_warehouses', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name');
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->json('address')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hw_inventory_stocks')) {
            Schema::create('hw_inventory_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('warehouse_id')->constrained('hw_warehouses')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('hw_products')->cascadeOnDelete();
                $table->foreignId('variation_id')->nullable()->constrained('hw_product_variations')->nullOnDelete();
                $table->unsignedInteger('quantity_on_hand')->default(0);
                $table->unsignedInteger('quantity_reserved')->default(0);
                $table->timestamps();
                $table->unique(['warehouse_id', 'product_id', 'variation_id'], 'hw_stock_unique');
            });
        }

        if (! Schema::hasTable('hw_inventory_movements')) {
            Schema::create('hw_inventory_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('warehouse_id')->constrained('hw_warehouses')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('hw_products')->cascadeOnDelete();
                $table->foreignId('variation_id')->nullable()->constrained('hw_product_variations')->nullOnDelete();
                $table->string('movement_type', 40);
                $table->integer('quantity_delta');
                $table->unsignedInteger('quantity_after')->default(0);
                $table->nullableMorphs('reference');
                $table->string('reason')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hw_stock_reservations')) {
            Schema::create('hw_stock_reservations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('warehouse_id')->constrained('hw_warehouses')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('hw_products')->cascadeOnDelete();
                $table->foreignId('variation_id')->nullable()->constrained('hw_product_variations')->nullOnDelete();
                $table->unsignedInteger('quantity');
                $table->string('status', 30)->default('active'); // active|committed|released|expired
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'expires_at']);
                $table->index(['order_id', 'status']);
            });
        }

        if (! Schema::hasTable('hw_carts')) {
            Schema::create('hw_carts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('guest_token', 64)->nullable()->unique();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->index('user_id');
            });
        }

        if (! Schema::hasTable('hw_cart_items')) {
            Schema::create('hw_cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cart_id')->constrained('hw_carts')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('hw_products')->cascadeOnDelete();
                $table->foreignId('variation_id')->nullable()->constrained('hw_product_variations')->nullOnDelete();
                $table->unsignedInteger('quantity')->default(1);
                $table->decimal('display_unit_price', 15, 2)->default(0);
                $table->timestamps();
                $table->unique(['cart_id', 'product_id', 'variation_id'], 'hw_cart_item_unique');
            });
        }

        if (! Schema::hasTable('hw_shipping_methods')) {
            Schema::create('hw_shipping_methods', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code', 50)->unique();
                $table->string('type', 30)->default('courier'); // post|courier|freight|pickup
                $table->decimal('base_price', 15, 2)->default(0);
                $table->decimal('price_per_kg', 15, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hw_customer_addresses')) {
            Schema::create('hw_customer_addresses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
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
        }

        if (! Schema::hasTable('hw_order_shipments')) {
            Schema::create('hw_order_shipments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('shipping_method_id')->nullable()->constrained('hw_shipping_methods')->nullOnDelete();
                $table->string('status', 30)->default('pending'); // pending|packed|shipped|delivered|returned
                $table->string('tracking_code')->nullable();
                $table->decimal('shipping_amount', 15, 2)->default(0);
                $table->json('address_snapshot')->nullable();
                $table->timestamp('shipped_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hw_coupons')) {
            Schema::create('hw_coupons', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('type', 20)->default('percent'); // percent|fixed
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
        }

        if (! Schema::hasTable('hw_product_reviews')) {
            Schema::create('hw_product_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('hw_products')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('author_name')->nullable();
                $table->unsignedTinyInteger('rating')->default(5);
                $table->string('title')->nullable();
                $table->text('body')->nullable();
                $table->string('status', 20)->default('pending'); // pending|approved|rejected
                $table->timestamps();
                $table->index(['product_id', 'status']);
            });
        }

        if (! Schema::hasTable('hw_wishlists')) {
            Schema::create('hw_wishlists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('hw_products')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'product_id']);
            });
        }

        if (! Schema::hasTable('hw_product_comparisons')) {
            Schema::create('hw_product_comparisons', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('guest_token', 64)->nullable();
                $table->foreignId('product_id')->constrained('hw_products')->cascadeOnDelete();
                $table->timestamps();
                $table->index(['user_id', 'guest_token']);
            });
        }

        if (! Schema::hasTable('hw_order_status_histories')) {
            Schema::create('hw_order_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->string('from_status')->nullable();
                $table->string('to_status');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }

        // ستون‌های افزایشی روی سفارش مشترک — فقط اگر هنوز نباشند
        if (! Schema::hasColumn('orders', 'shipping_amount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('shipping_amount', 15, 2)->default(0)->after('tax_amount');
            });
        }

        if (! Schema::hasColumn('orders', 'inventory_commit_status')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('inventory_commit_status', 30)->nullable()->after('fulfillment_status');
            });
        }

        if (! Schema::hasColumn('order_items', 'line_kind')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->string('line_kind', 40)->nullable()->after('product_id');
            });
        }

        if (! Schema::hasColumn('order_items', 'metadata')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->json('metadata')->nullable()->after('line_total');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_items', 'line_kind') || Schema::hasColumn('order_items', 'metadata')) {
            Schema::table('order_items', function (Blueprint $table) {
                $drop = array_values(array_filter([
                    Schema::hasColumn('order_items', 'line_kind') ? 'line_kind' : null,
                    Schema::hasColumn('order_items', 'metadata') ? 'metadata' : null,
                ]));
                if ($drop !== []) {
                    $table->dropColumn($drop);
                }
            });
        }

        // shipping_amount ممکن است از قبل در دیتابیس بوده باشد؛ فقط inventory_commit_status را برمی‌داریم
        if (Schema::hasColumn('orders', 'inventory_commit_status')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('inventory_commit_status');
            });
        }

        Schema::dropIfExists('hw_order_status_histories');
        Schema::dropIfExists('hw_product_comparisons');
        Schema::dropIfExists('hw_wishlists');
        Schema::dropIfExists('hw_product_reviews');
        Schema::dropIfExists('hw_coupons');
        Schema::dropIfExists('hw_order_shipments');
        Schema::dropIfExists('hw_customer_addresses');
        Schema::dropIfExists('hw_shipping_methods');
        Schema::dropIfExists('hw_cart_items');
        Schema::dropIfExists('hw_carts');
        Schema::dropIfExists('hw_stock_reservations');
        Schema::dropIfExists('hw_inventory_movements');
        Schema::dropIfExists('hw_inventory_stocks');
        Schema::dropIfExists('hw_warehouses');
    }
};
