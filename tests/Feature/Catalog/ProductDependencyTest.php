<?php

namespace Tests\Feature\Catalog;

use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductDependencyRule;
use Packages\Catalog\Services\ProductDependencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductDependencyTest extends TestCase
{
    use RefreshDatabase;

    private function makeProducts(array $overrides = []): array
    {
        $create = fn (array $data) => Product::create(array_merge([
            'name' => 'محصول تست',
            'slug' => 'test-product-'.str()->random(6),
            'type' => Product::TYPE_MAIN,
            'is_active' => true,
        ], $data));

        return [
            'main' => $create(['name' => 'سیستم اصلی', 'slug' => 'main-system']),
            'sub' => $create(['name' => 'زیرسیستم', 'slug' => 'subsystem', 'type' => Product::TYPE_SUBSYSTEM]),
            'optional' => $create(['name' => 'ویژگی اختياري', 'slug' => 'optional-feature', 'type' => Product::TYPE_OPTIONAL_FEATURE]),
            'rival' => $create(['name' => 'محصول حریف', 'slug' => 'rival-product', 'type' => Product::TYPE_SOFTWARE]),
        ];
    }

    public function test_requires_rule_blocks_selection_without_target(): void
    {
        $products = $this->makeProducts();

        ProductDependencyRule::create([
            'source_product_id' => $products['sub']->id,
            'relation_type' => ProductDependencyRule::REL_REQUIRES,
            'target_product_id' => $products['main']->id,
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(ProductDependencyService::class)->validateSelection([
            $products['sub']->id => 1,
        ]);
    }

    public function test_requires_rule_passes_when_target_selected(): void
    {
        $products = $this->makeProducts();

        ProductDependencyRule::create([
            'source_product_id' => $products['sub']->id,
            'relation_type' => ProductDependencyRule::REL_REQUIRES,
            'target_product_id' => $products['main']->id,
            'is_active' => true,
        ]);

        $result = app(ProductDependencyService::class)->validateSelection([
            $products['sub']->id => 1,
            $products['main']->id => 1,
        ]);

        $this->assertTrue(is_array($result));
    }

    public function test_excludes_rule_blocks_combined_selection(): void
    {
        $products = $this->makeProducts();

        ProductDependencyRule::create([
            'source_product_id' => $products['main']->id,
            'relation_type' => ProductDependencyRule::REL_EXCLUDES,
            'target_product_id' => $products['rival']->id,
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(ProductDependencyService::class)->validateSelection([
            $products['main']->id => 1,
            $products['rival']->id => 1,
        ]);
    }

    public function test_mutually_exclusive_rule_blocks_combined_selection(): void
    {
        $products = $this->makeProducts();

        ProductDependencyRule::create([
            'source_product_id' => $products['main']->id,
            'relation_type' => ProductDependencyRule::REL_MUTUALLY_EXCLUSIVE,
            'target_product_id' => $products['rival']->id,
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(ProductDependencyService::class)->validateSelection([
            $products['main']->id => 1,
            $products['rival']->id => 1,
        ]);
    }

    public function test_min_quantity_rule_validates_quantity(): void
    {
        $products = $this->makeProducts();

        ProductDependencyRule::create([
            'source_product_id' => $products['main']->id,
            'relation_type' => ProductDependencyRule::REL_MIN_QUANTITY,
            'target_product_id' => null,
            'min_quantity' => 3,
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(ProductDependencyService::class)->validateSelection([
            $products['main']->id => 1,
        ]);
    }

    public function test_min_quantity_rule_passes_above_limit(): void
    {
        $products = $this->makeProducts();

        ProductDependencyRule::create([
            'source_product_id' => $products['main']->id,
            'relation_type' => ProductDependencyRule::REL_MIN_QUANTITY,
            'target_product_id' => null,
            'min_quantity' => 2,
            'is_active' => true,
        ]);

        $result = app(ProductDependencyService::class)->validateSelection([
            $products['main']->id => 3,
        ]);

        $this->assertTrue(is_array($result));
    }

    public function test_max_quantity_rule_validates_quantity(): void
    {
        $products = $this->makeProducts();

        ProductDependencyRule::create([
            'source_product_id' => $products['main']->id,
            'relation_type' => ProductDependencyRule::REL_MAX_QUANTITY,
            'target_product_id' => null,
            'max_quantity' => 2,
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(ProductDependencyService::class)->validateSelection([
            $products['main']->id => 5,
        ]);
    }

    public function test_circular_dependency_is_prevented(): void
    {
        $products = $this->makeProducts();
        $dependency = app(ProductDependencyService::class);

        ProductDependencyRule::create([
            'source_product_id' => $products['main']->id,
            'relation_type' => ProductDependencyRule::REL_REQUIRES,
            'target_product_id' => $products['sub']->id,
            'is_active' => true,
        ]);

        $this->assertTrue($dependency->wouldCreateCycle($products['sub']->id, $products['main']->id));
        $this->assertFalse($dependency->wouldCreateCycle($products['optional']->id, $products['main']->id));
    }

    public function test_transitive_required_products_are_resolved(): void
    {
        $products = $this->makeProducts();
        $dependency = app(ProductDependencyService::class);

        ProductDependencyRule::create([
            'source_product_id' => $products['sub']->id,
            'relation_type' => ProductDependencyRule::REL_REQUIRES,
            'target_product_id' => $products['main']->id,
            'is_active' => true,
        ]);

        ProductDependencyRule::create([
            'source_product_id' => $products['optional']->id,
            'relation_type' => ProductDependencyRule::REL_REQUIRES,
            'target_product_id' => $products['sub']->id,
            'is_active' => true,
        ]);

        $result = $dependency->validateSelection([
            $products['optional']->id => 1,
        ]);

        $this->assertContains($products['sub']->id, $result['required']);
        $this->assertContains($products['main']->id, $result['required']);
    }

    public function test_inactive_product_fails_validation(): void
    {
        $products = $this->makeProducts();

        $inactive = Product::create([
            'name' => 'غیرفعال',
            'slug' => 'inactive-product',
            'type' => Product::TYPE_MAIN,
            'is_active' => false,
        ]);

        $this->expectException(ValidationException::class);
        app(ProductDependencyService::class)->validateSelection([
            $inactive->id => 1,
        ]);
    }
}
