<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * hw_* was an intermediate implementation that reused shared orders/payments.
 * Store module (store_*) replaces it. All hw_* tables were empty at cutover.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'hw_order_status_histories',
            'hw_product_comparisons',
            'hw_wishlists',
            'hw_product_reviews',
            'hw_coupons',
            'hw_order_shipments',
            'hw_customer_addresses',
            'hw_shipping_methods',
            'hw_cart_items',
            'hw_carts',
            'hw_stock_reservations',
            'hw_inventory_movements',
            'hw_inventory_stocks',
            'hw_warehouses',
            'hw_product_relations',
            'hw_product_variations',
            'hw_product_images',
            'hw_product_attribute_value',
            'hw_category_product',
            'hw_products',
            'hw_attribute_category',
            'hw_attribute_values',
            'hw_attributes',
            'hw_categories',
            'hw_brands',
        ];

        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        // irreversible intentional cutover — recreate via 2026_11_17_200000/200100 if needed
    }
};
