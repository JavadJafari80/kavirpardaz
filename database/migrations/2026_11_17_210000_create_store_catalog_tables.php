<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo_path')->nullable();
            $table->text('description')->nullable();
            $table->string('website')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('store_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('store_categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('image_path')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['parent_id', 'is_active', 'sort_order']);
        });

        Schema::create('store_attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('type', 30)->default('select');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_filterable')->default(true);
            $table->boolean('show_on_product')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('store_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('store_attributes')->cascadeOnDelete();
            $table->string('value');
            $table->string('slug');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['attribute_id', 'slug']);
        });

        Schema::create('store_attribute_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('store_attributes')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('store_categories')->cascadeOnDelete();
            $table->unique(['attribute_id', 'category_id']);
        });

        Schema::create('store_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->nullable()->constrained('store_brands')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->nullable()->unique();
            $table->string('barcode')->nullable();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->decimal('regular_price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->boolean('manage_stock')->default(true);
            $table->unsignedInteger('stock_qty')->default(0);
            $table->string('stock_status', 30)->default('in_stock');
            $table->boolean('allow_backorder')->default(false);
            $table->unsignedInteger('low_stock_threshold')->default(5);
            $table->string('publish_status', 30)->default('draft');
            $table->boolean('show_in_shop')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->string('product_type', 30)->default('simple');
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->string('og_image_path')->nullable();
            $table->string('canonical_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('sales_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['publish_status', 'show_in_shop', 'is_featured']);
            $table->index(['brand_id', 'stock_status']);
        });

        Schema::create('store_category_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('store_categories')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->unique(['category_id', 'product_id']);
            $table->index(['product_id', 'is_primary']);
        });

        Schema::create('store_product_attribute_value', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained('store_attributes')->cascadeOnDelete();
            $table->foreignId('attribute_value_id')->nullable()->constrained('store_attribute_values')->nullOnDelete();
            $table->string('custom_value')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('show_on_product')->default(true);
            $table->boolean('is_filterable')->default(true);
            $table->index(['product_id', 'attribute_id']);
        });

        Schema::create('store_product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->string('alt')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['product_id', 'is_primary', 'sort_order']);
        });

        Schema::create('store_product_variations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->string('sku')->nullable()->unique();
            $table->string('label')->nullable();
            $table->json('option_map')->nullable();
            $table->decimal('price', 15, 2)->nullable();
            $table->decimal('sale_price', 15, 2)->nullable();
            $table->boolean('manage_stock')->default(true);
            $table->unsignedInteger('stock_qty')->default(0);
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('store_product_relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
            $table->foreignId('related_product_id')->constrained('store_products')->cascadeOnDelete();
            $table->string('relation_type', 30)->default('related');
            $table->unsignedInteger('sort_order')->default(0);
            $table->unique(['product_id', 'related_product_id', 'relation_type'], 'store_prod_rel_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_product_relations');
        Schema::dropIfExists('store_product_variations');
        Schema::dropIfExists('store_product_images');
        Schema::dropIfExists('store_product_attribute_value');
        Schema::dropIfExists('store_category_product');
        Schema::dropIfExists('store_products');
        Schema::dropIfExists('store_attribute_category');
        Schema::dropIfExists('store_attribute_values');
        Schema::dropIfExists('store_attributes');
        Schema::dropIfExists('store_categories');
        Schema::dropIfExists('store_brands');
    }
};
