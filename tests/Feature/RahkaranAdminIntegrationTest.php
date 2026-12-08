<?php

namespace Tests\Feature;

use Packages\Catalog\Http\Livewire\ProductList;
use App\Livewire\Admin\Catalog\RahkaranPageManager;
use Packages\Customers\Models\Lead;
use Packages\Catalog\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\Content\RahkaranPageContent;
use Database\Seeders\RahkaranProductsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RahkaranAdminIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::create(['role_name' => 'مدیر', 'role_type' => 'admin']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RahkaranProductsSeeder::class);
    }

    public function test_rahkaran_products_appear_in_admin_catalog_list(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ProductList::class)
            ->assertSee('راهکاران ابری')
            ->assertSee('rahkaran-cloud')
            ->assertSee('راهکاران On-Premise')
            ->assertSee('Inquiry Only');
    }

    public function test_admin_can_update_inquiry_product_without_pricing_calculator(): void
    {
        $this->actingAs($this->admin());
        $product = Product::where('slug', 'rahkaran-cloud')->firstOrFail();

        Livewire::test(ProductList::class)
            ->call('openForm', $product->id)
            ->set('name', 'راهکاران ابری سازمانی')
            ->set('nameEn', 'Rahkaran Cloud Enterprise')
            ->set('calculatorType', Product::CALCULATOR_INQUIRY)
            ->set('priceType', Product::PRICE_INQUIRY)
            ->set('publishStatus', Product::PUBLISH_PUBLISHED)
            ->set('ctaLabel', 'مشاوره تخصصی')
            ->call('saveProduct')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame('راهکاران ابری سازمانی', $product->name);
        $this->assertSame(Product::CALCULATOR_INQUIRY, $product->calculator_type);
        $this->assertSame(Product::PRICE_INQUIRY, $product->price_type);
        $this->assertSame(0.0, (float) $product->base_price);
        $this->assertSame('مشاوره تخصصی', $product->cta_label);
    }

    public function test_unpublished_rahkaran_product_is_hidden_from_public(): void
    {
        $product = Product::where('slug', 'rahkaran-cloud')->firstOrFail();
        $product->update([
            'is_active' => false,
            'publish_status' => Product::PUBLISH_DRAFT,
        ]);

        $this->get(route('products.rahkaran.cloud'))->assertNotFound();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('products.rahkaran.cloud'), false);
    }

    public function test_admin_can_manage_rahkaran_page_content(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(RahkaranPageManager::class, ['variant' => 'cloud'])
            ->assertSee('محتوای صفحات راهکاران')
            ->set('title', 'راهکاران ابری ویرایش‌شده')
            ->set('lead', 'توضیح جدید برای صفحه معرفی')
            ->set('cta_title', 'درخواست مشاوره تخصصی')
            ->call('save')
            ->assertHasNoErrors();

        $this->get(route('products.rahkaran.cloud'))
            ->assertOk()
            ->assertSee('راهکاران ابری ویرایش‌شده')
            ->assertSee('توضیح جدید برای صفحه معرفی')
            ->assertDontSee('افزودن به سبد')
            ->assertDontSee('ماشین‌حساب قیمت');
    }

    public function test_inquiry_lead_is_linked_to_product_and_visible_in_crm_context(): void
    {
        $product = Product::where('slug', 'rahkaran-cloud')->firstOrFail();

        $this->from(route('products.rahkaran.cloud'))
            ->post(route('products.rahkaran.inquire'), [
                'variant' => 'cloud',
                'name' => 'مدیر IT',
                'phone' => '09123334455',
                'company' => 'هلدینگ نمونه',
                'message' => 'نیاز به استقرار راهکاران ابری',
                'website' => '',
            ])
            ->assertRedirect();

        $lead = Lead::query()->where('full_name', 'مدیر IT')->first();
        $this->assertNotNull($lead);
        $this->assertSame($product->id, $lead->product_id);
        $this->assertSame(Lead::SOURCE_CONSULTATION, $lead->source);
        $this->assertStringContainsString('راهکاران', (string) $lead->interested_service);
    }

    public function test_on_premise_product_exists_as_draft_for_admin_only(): void
    {
        $product = Product::where('slug', 'rahkaran-on-premise')->firstOrFail();

        $this->assertFalse((bool) $product->is_active);
        $this->assertSame(Product::PUBLISH_DRAFT, $product->publish_status);
        $this->assertFalse((bool) $product->show_in_menu);
        $this->get(route('products.rahkaran.on-premise'))->assertNotFound();
    }

    public function test_sepidar_style_products_still_use_calculator_types(): void
    {
        $module = Product::query()->create([
            'name' => 'سپیدار تست',
            'slug' => 'sepidar-test-keep',
            'type' => Product::TYPE_SOFTWARE,
            'calculator_type' => Product::CALCULATOR_MODULE,
            'price_type' => Product::PRICE_FIXED,
            'base_price' => 1000,
            'is_active' => true,
            'publish_status' => Product::PUBLISH_PUBLISHED,
        ]);

        $this->assertFalse($module->isInquiryOnly());
        $this->assertSame(Product::CALCULATOR_MODULE, $module->calculator_type);
        $this->assertArrayHasKey(Product::CALCULATOR_MODULE, Product::CALCULATOR_TYPES);
        $this->assertArrayHasKey(Product::CALCULATOR_DASHT, Product::CALCULATOR_TYPES);
        $this->assertArrayHasKey(Product::CALCULATOR_CLOUD, Product::CALCULATOR_TYPES);
    }

    public function test_guest_cannot_access_rahkaran_content_admin(): void
    {
        $this->get(route('catalog.rahkaran-pages'))->assertRedirect();
    }

    public function test_content_service_merges_defaults_and_flush_works(): void
    {
        /** @var RahkaranPageContent $service */
        $service = app(RahkaranPageContent::class);
        $page = $service->for('cloud');
        $this->assertSame('cloud', $page['variant']);
        $this->assertNotEmpty($page['modules']);
        $service->flushCache('cloud');
        $this->assertSame('cloud', $service->for('cloud')['variant']);
    }
}
