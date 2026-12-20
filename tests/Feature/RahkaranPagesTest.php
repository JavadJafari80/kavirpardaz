<?php

namespace Tests\Feature;

use Packages\Customers\Models\Lead;
use Packages\Catalog\Models\Product;
use Database\Seeders\RahkaranProductsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RahkaranPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RahkaranProductsSeeder::class);
    }

    public function test_rahkaran_cloud_page_renders(): void
    {
        $this->get(route('products.rahkaran.cloud'))
            ->assertOk()
            ->assertSee('راهکاران ابری')
            ->assertSee('درخواست مشاوره')
            ->assertSee('دفترکل')
            ->assertSee('فروش داخلی')
            ->assertSee('بهای تمام‌شده')
            ->assertSee('مدیریت مکاتبات')
            ->assertSee('درخواست دمو')
            ->assertSee('استعلام')
            ->assertSee('خانواده راهکاران')
            ->assertDontSee('افزودن به سبد')
            ->assertDontSee('ماشین‌حساب قیمت');
    }

    public function test_rahkaran_on_premise_page_is_not_public(): void
    {
        $this->get(route('products.rahkaran.on-premise'))->assertNotFound();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('راهکاران On-Premise')
            ->assertDontSee(route('products.rahkaran.on-premise'), false);

        // درخواست جدا تا previous URL صفحهٔ تست on-premise نشود
        $this->get(route('products.rahkaran.cloud'))
            ->assertOk()
            ->assertDontSee('راهکاران On-Premise')
            ->assertDontSee('مدل دیگر خانواده راهکاران');
    }

    public function test_demo_request_creates_lead(): void
    {
        $this->from(route('products.rahkaran.cloud'))
            ->post(route('products.rahkaran.inquire'), [
                'variant' => 'cloud',
                'request_type' => 'demo',
                'name' => 'کاربر دمو',
                'phone' => '09123334455',
                'company' => 'شرکت نمونه',
                'message' => 'درخواست دمو راهکاران',
                'website' => '',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('leads', [
            'full_name' => 'کاربر دمو',
            'interested_service' => 'درخواست دمو راهکاران ابری',
        ]);
    }

    public function test_inquiry_form_creates_lead(): void
    {
        $this->from(route('products.rahkaran.cloud'))
            ->post(route('products.rahkaran.inquire'), [
                'variant' => 'cloud',
                'name' => 'کاربر تست',
                'phone' => '09121234567',
                'company' => 'شرکت نمونه',
                'message' => 'نیاز به مشاوره ERP',
                'website' => '',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('leads', [
            'full_name' => 'کاربر تست',
            'source' => Lead::SOURCE_CONSULTATION,
        ]);
    }

    public function test_honeypot_rejects_spam(): void
    {
        $this->from(route('products.rahkaran.cloud'))
            ->post(route('products.rahkaran.inquire'), [
                'variant' => 'cloud',
                'name' => 'اسپمر',
                'phone' => '09120000000',
                'website' => 'http://spam.test',
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseMissing('leads', [
            'full_name' => 'اسپمر',
        ]);
    }

    public function test_products_appear_in_menu_and_search(): void
    {
        $this->assertTrue(Product::where('slug', 'rahkaran-cloud')->exists());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('راهکاران ابری')
            ->assertSee(route('products.rahkaran.cloud'), false);

        $this->get(route('catalog.search', ['q' => 'راهکاران']))
            ->assertOk()
            ->assertSee('راهکاران');
    }

    public function test_legacy_slug_redirects_to_landing(): void
    {
        $this->get('/products/rahkaran-cloud')
            ->assertRedirect(route('products.rahkaran.cloud'));
    }
}
