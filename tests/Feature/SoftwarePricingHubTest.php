<?php

namespace Tests\Feature;

use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SoftwarePricingHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_pricing_hub_lists_published_software_and_hides_unpublished(): void
    {
        $category = ProductCategory::create([
            'name' => 'سپیدار',
            'slug' => 'sepidar-hub-cat',
            'is_active' => true,
        ]);

        $sepidar = Product::create([
            'category_id' => $category->id,
            'type' => Product::TYPE_SYSTEM,
            'name' => 'نرم‌افزار حسابداری سپیدار',
            'slug' => 'sepidar-hub-main',
            'short_description' => 'ماشین‌حساب سپیدار',
            'calculator_type' => Product::CALCULATOR_MODULE,
            'price_type' => Product::PRICE_FIXED,
            'base_price' => 1000,
            'is_active' => true,
            'publish_status' => Product::PUBLISH_PUBLISHED,
            'sort_order' => 1,
        ]);

        PricingPlan::create([
            'product_id' => $sepidar->id,
            'name' => 'پلن سپیدار',
            'slug' => 'sepidar-hub-plan',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $draft = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'محصول پیش‌نویس',
            'slug' => 'draft-software-hub',
            'calculator_type' => Product::CALCULATOR_MODULE,
            'price_type' => Product::PRICE_FIXED,
            'base_price' => 1000,
            'is_active' => true,
            'publish_status' => Product::PUBLISH_DRAFT,
        ]);

        $inactive = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'محصول غیرفعال',
            'slug' => 'inactive-software-hub',
            'calculator_type' => Product::CALCULATOR_MODULE,
            'price_type' => Product::PRICE_FIXED,
            'base_price' => 1000,
            'is_active' => false,
            'publish_status' => Product::PUBLISH_PUBLISHED,
        ]);

        $response = $this->get(route('pricing'));

        $response->assertOk()
            ->assertSee('راهکار مناسب کسب‌وکار خود را انتخاب کنید', false)
            ->assertSee('نرم‌افزار حسابداری سپیدار', false)
            ->assertSee(route('products.price', ['slug' => $sepidar->slug]), false)
            ->assertDontSee('محصول پیش‌نویس', false)
            ->assertDontSee('محصول غیرفعال', false)
            ->assertDontSee('نوع خرید را انتخاب کنید', false);
    }

    public function test_inquiry_products_link_to_landing_not_generic_wizard(): void
    {
        $rahkaran = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'راهکاران ابری',
            'slug' => 'rahkaran-cloud',
            'short_description' => 'ERP ابری',
            'calculator_type' => Product::CALCULATOR_INQUIRY,
            'price_type' => Product::PRICE_INQUIRY,
            'cta_label' => 'درخواست مشاوره',
            'is_active' => true,
            'publish_status' => Product::PUBLISH_PUBLISHED,
            'is_featured' => true,
        ]);

        $response = $this->get(route('pricing'));

        $response->assertOk()
            ->assertSee('راهکاران ابری', false)
            ->assertSee(route('products.rahkaran.cloud'), false)
            ->assertSee('درخواست مشاوره', false)
            ->assertDontSee(route('products.price', ['slug' => $rahkaran->slug]), false);
    }

    public function test_legacy_configurator_remains_available_on_dedicated_route(): void
    {
        $this->get(route('pricing.configurator'))
            ->assertOk()
            ->assertSee('پیکربندی قیمت نرم‌افزار', false)
            ->assertSee('بازگشت به کاتالوگ محصولات', false);
    }

    public function test_product_calculator_pages_still_work(): void
    {
        $product = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سپیدار ابری تست',
            'slug' => 'sepidar-cloud-hub-test',
            'calculator_type' => Product::CALCULATOR_CLOUD,
            'price_type' => Product::PRICE_FIXED,
            'base_price' => 0,
            'is_active' => true,
            'publish_status' => Product::PUBLISH_PUBLISHED,
        ]);

        PricingPlan::create([
            'product_id' => $product->id,
            'name' => 'پلن ابری',
            'slug' => 'cloud-hub-plan',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->get(route('products.price', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee('سپیدار ابری تست', false);
    }
}
