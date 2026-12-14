<?php

namespace Tests\Feature\Catalog;

use App\Helpers\FormatHelper;
use App\Models\User;
use App\Services\SoftwareDocuments\SoftwareDocumentDataBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Catalog\Database\Seeders\SepidarEducationalProductSeeder;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use Packages\Catalog\Models\TaxRate;
use Packages\Catalog\Services\SoftwareHubService;
use Packages\Education\Models\Category;
use Packages\Education\Models\Course;
use Packages\Education\Models\Entitlement;
use Packages\Education\Models\Module;
use Packages\Education\Models\SoftwareMapping;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\EducationFulfillmentService;
use Packages\Education\Support\EducationSource;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingPlan;
use Packages\Pricing\Services\ModulePricingService;
use Packages\Sales\Http\Livewire\Public\FixedProductPurchase;
use Packages\Sales\Models\Order;
use Packages\Sales\Services\CheckoutService;
use Packages\Site\Services\PublicMenuService;
use Tests\TestCase;

class SepidarEducationalProductTest extends TestCase
{
    use RefreshDatabase;

    private function buyer(): array
    {
        return [
            'name' => 'علی محمدی',
            'mobile' => '09123456789',
            'type' => 'individual',
            'national_id' => '0013542419',
            'address' => 'کرمان، خیابان شهید بهشتی، پلاک ۱۲',
            'postal_code' => '7613654111',
        ];
    }

    private function seedProduct(): Product
    {
        $this->seed(SepidarEducationalProductSeeder::class);

        return Product::query()->where('slug', SepidarEducationalProductSeeder::SLUG)->firstOrFail();
    }

    public function test_page_shows_base_tax_and_final_amount_without_the_calculator(): void
    {
        $product = $this->seedProduct();

        $this->get(route('products.price', ['slug' => $product->slug]))
            ->assertRedirect(route('products.show', ['slug' => $product->slug]));

        $this->get(route('products.show', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee(FormatHelper::faMoney(2000000))
            ->assertSee(FormatHelper::faMoney(200000))
            ->assertSee(FormatHelper::faMoney(2200000))
            ->assertSee('خرید')
            ->assertDontSee('اطلاعات خریدار')
            ->assertDontSee('خرید و ادامه پرداخت')
            ->assertSee('امکان ثبت ۱۰۰ سند')
            ->assertSee('دانشجویان و دانش‌آموزان')
            ->assertSee('img/products/sepidar-educational/feature-table.png')
            ->assertDontSee('sepidarsystem.com/education', false)
            ->assertDontSee('id="kpa-calculator"', false)
            ->assertDontSee('محاسبه قیمت')
            ->assertDontSee('public.module-pricing', false);

        $card = app(SoftwareHubService::class)->resolveCard($product);
        $this->assertSame('fixed', $card['mode']);
        $this->assertSame('خرید', $card['primary']['label']);
        $this->assertSame(route('products.show', ['slug' => $product->slug]), $card['primary']['url']);
        $this->assertSame('قیمت ثابت', $card['badge']);
        $this->assertNotSame('ماشین‌حساب ماژولی', $card['badge']);

        $menuUrls = collect(app(PublicMenuService::class)->megaMenuGroups())
            ->flatMap(fn (array $group) => $group['items'])
            ->pluck('url');
        $this->assertTrue($menuUrls->contains(route('products.show', ['slug' => $product->slug])));
        $this->assertFalse($menuUrls->contains(route('products.price', ['slug' => $product->slug])));
    }

    public function test_server_quote_ignores_client_amounts_and_freezes_the_snapshot(): void
    {
        $product = $this->seedProduct();
        $checkout = app(CheckoutService::class);

        $quote = $checkout->quoteFixed($product->slug);
        $this->assertSame(0, bccomp('2000000.00', $quote['base'], 2));
        $this->assertSame(0, bccomp('200000.00', $quote['tax_amount'], 2));
        $this->assertSame(0, bccomp('2200000.00', $quote['total'], 2));
        $this->assertSame('10.0000', $quote['tax_rate']['rate']);

        $order = $checkout->createFixedOrder($product->slug, $this->buyer());

        $this->assertSame(Order::SOURCE_CHECKOUT, $order->source);
        $this->assertFalse($order->isHardwareOrder());
        $this->assertSame(0, bccomp('2000000.00', (string) $order->subtotal, 2));
        $this->assertSame(0, bccomp('0.00', (string) $order->discount_amount, 2));
        $this->assertSame(0, bccomp('200000.00', (string) $order->tax_amount, 2));
        $this->assertSame(0, bccomp('2200000.00', (string) $order->total_amount, 2));
        $this->assertSame('fixed_software', $order->snapshot['kind']);
        $this->assertSame([], $order->snapshot['module_ids']);
        $this->assertSame($quote['tax_rate']['id'], $order->snapshot['totals']['tax_rate']['id']);
        $this->assertSame(0, bccomp('2200000.00', $order->snapshot['totals']['total'], 2));
        $this->assertNull($order->snapshot['education_subject_type']);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(0, bccomp('2000000.00', (string) $order->items->first()->line_total, 2));

        $product->update(['base_price' => 9000000, 'name' => 'نام ویرایش‌شده']);
        $order->refresh();
        $this->assertSame(0, bccomp('2200000.00', (string) $order->total_amount, 2));
        $this->assertSame('نسخه آموزشی نرم‌افزار سپیدار', $order->snapshot['product_name']);

        $document = app(SoftwareDocumentDataBuilder::class)->fromOrder($order->fresh('items'));
        $this->assertSame(0, bccomp('200000.00', $document->totals['tax_amount'], 2));
        $this->assertSame(0, bccomp('2200000.00', $document->totals['total_amount'], 2));
        $this->assertCount(1, $document->lines);
        $this->assertSame(0, bccomp('2000000.00', $document->lines[0]['line_net'], 2));
        $this->assertSame(0, bccomp('200000.00', $document->lines[0]['tax'], 2));
        $this->assertSame(0, bccomp('2200000.00', $document->lines[0]['line_payable'], 2));

        $this->get(route('checkout.payment', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertOk()
            ->assertSee('نسخه آموزشی نرم‌افزار سپیدار')
            ->assertSee('2,200,000');
    }

    public function test_livewire_purchase_uses_the_server_total(): void
    {
        $product = $this->seedProduct();
        $buyer = $this->buyer();

        Livewire::test(FixedProductPurchase::class, ['slug' => $product->slug])
            ->assertDontSee('اطلاعات خریدار')
            ->call('openBuyer')
            ->assertSee('اطلاعات خریدار')
            ->assertSee('خرید و ادامه پرداخت')
            ->set('buyerName', $buyer['name'])
            ->set('buyerMobile', $buyer['mobile'])
            ->set('buyerNationalId', $buyer['national_id'])
            ->set('buyerAddress', $buyer['address'])
            ->set('buyerPostalCode', $buyer['postal_code'])
            ->call('buy')
            ->assertRedirect();

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $this->assertSame(0, bccomp('2200000.00', (string) $order->total_amount, 2));
        $this->assertSame([], $order->snapshot['module_ids']);
    }

    public function test_module_calculator_pricing_stays_independent(): void
    {
        $tax = TaxRate::query()->create([
            'name' => 'مالیات آزمون',
            'rate' => 10,
            'effective_from' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);
        $moduleProduct = Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سپیدار ماژولی',
            'slug' => 'sepidar-modular-control',
            'base_price' => 0,
            'price_type' => Product::PRICE_FIXED,
            'calculator_type' => Product::CALCULATOR_MODULE,
            'is_active' => true,
            'publish_status' => Product::PUBLISH_PUBLISHED,
        ]);
        $plan = PricingPlan::query()->create([
            'product_id' => $moduleProduct->id,
            'tax_rate_id' => $tax->id,
            'name' => 'طرح پایه',
            'slug' => 'sepidar-modular-control',
            'currency' => 'تومان',
            'base_price' => 1000000,
            'discount_percent' => 0,
            'promo_is_active' => false,
            'concurrent_discount_percent' => 0,
            'concurrent_discount_amount' => 0,
            'is_active' => true,
        ]);

        $calculation = app(ModulePricingService::class)->calculate($plan, [], []);
        $this->assertSame(0, bccomp('1100000.00', $calculation['total'], 2));
        $this->assertSame(0, bccomp('100000.00', $calculation['tax_amount'], 2));

        $this->get(route('products.show', ['slug' => $moduleProduct->slug]))
            ->assertRedirect(route('products.price', ['slug' => $moduleProduct->slug]));

        $card = app(SoftwareHubService::class)->resolveCard($moduleProduct->fresh('activePricingPlan'));
        $this->assertSame('calculator', $card['mode']);
        $this->assertSame('محاسبه قیمت', $card['primary']['label']);
    }

    public function test_purchase_does_not_grant_education_unless_one_subject_is_linked_and_refund_revokes_it(): void
    {
        $product = $this->seedProduct();
        $user = User::factory()->create(['phone' => '09123456789']);
        $category = Category::query()->create(['name' => 'آموزش', 'slug' => 'edu-cat', 'is_active' => true]);
        $linked = Course::query()->create([
            'category_id' => $category->id,
            'title' => 'دوره متصل',
            'slug' => 'linked-course',
            'level' => 'all',
            'price' => 1000,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $other = Course::query()->create([
            'category_id' => $category->id,
            'title' => 'دوره دیگر',
            'slug' => 'other-course',
            'level' => 'all',
            'price' => 1000,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $eduModule = Module::query()->create([
            'course_id' => $other->id,
            'title' => 'ماژول نرم‌افزار',
            'slug' => 'software-module',
            'price' => 100,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $plan = PricingPlan::query()->create([
            'product_id' => $product->id,
            'name' => 'نباید استفاده شود',
            'slug' => 'unused-plan',
            'base_price' => 1,
            'is_active' => false,
        ]);
        $pricingModule = PricingModule::query()->create([
            'pricing_plan_id' => $plan->id,
            'name' => 'حسابداری',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 500000,
            'is_active' => true,
        ]);
        SoftwareMapping::query()->create([
            'module_id' => $eduModule->id,
            'pricing_module_id' => $pricingModule->id,
        ]);

        $plain = app(CheckoutService::class)->createFixedOrder($product->slug, $this->buyer(), $user);
        $plain->update([
            'status' => Order::STATUS_PAID,
            'payment_status' => Order::PAYMENT_PAID,
            'paid_amount' => $plain->total_amount,
        ]);
        $snapshot = $plain->snapshot;
        $snapshot['module_ids'] = [$pricingModule->id];
        $plain->update(['snapshot' => $snapshot]);
        app(EducationFulfillmentService::class)->syncOrder($plain->fresh());

        $this->assertSame(0, Entitlement::query()->count());
        $access = app(EducationAccessService::class);
        $this->assertFalse($access->canAccessCourse($user, $linked));
        $this->assertFalse($access->canAccessCourse($user, $other));

        $product->update([
            'education_subject_type' => 'course',
            'education_subject_id' => $linked->id,
        ]);
        $linkedOrder = app(CheckoutService::class)->createFixedOrder($product->slug, $this->buyer(), $user);
        $this->assertSame('course', $linkedOrder->snapshot['education_subject_type']);
        $this->assertSame($linked->id, $linkedOrder->snapshot['education_subject_id']);
        $this->assertSame([], $linkedOrder->snapshot['module_ids']);

        $product->update(['education_subject_id' => $other->id]);
        $linkedOrder->refresh();
        $this->assertSame($linked->id, $linkedOrder->snapshot['education_subject_id']);

        $linkedOrder->update([
            'status' => Order::STATUS_PAID,
            'payment_status' => Order::PAYMENT_PAID,
            'paid_amount' => $linkedOrder->total_amount,
        ]);
        app(EducationFulfillmentService::class)->syncOrder($linkedOrder->fresh());

        $this->assertSame(1, Entitlement::query()->whereNull('revoked_at')->count());
        $this->assertTrue($access->canAccessCourse($user, $linked->fresh()));
        $this->assertFalse($access->canAccessCourse($user, $other->fresh()));
        $this->assertSame(0, Entitlement::query()->where('source', EducationSource::SOFTWARE_PURCHASE)->count());

        $linkedOrder->update([
            'status' => Order::STATUS_REFUNDED,
            'payment_status' => Order::PAYMENT_REFUNDED,
        ]);
        app(EducationFulfillmentService::class)->syncOrder($linkedOrder->fresh());

        $this->assertSame(0, Entitlement::query()->whereNull('revoked_at')->count());
        $this->assertFalse($access->canAccessCourse($user, $linked->fresh()));
        $this->assertNotNull(Entitlement::query()->first()->revoked_at);
    }

    public function test_educational_edition_is_placed_in_the_sepidar_header_menu(): void
    {
        $sepidar = ProductCategory::query()->create([
            'name' => 'نرم‌افزارهای حسابداری سپیدار',
            'slug' => 'sepidar-accounting',
            'menu_title' => 'سپیدار',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $cloud = ProductCategory::query()->create([
            'name' => 'سپیدار ابری',
            'slug' => 'sepidar-cloud-product',
            'menu_title' => 'سپیدار ابری',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $product = $this->seedProduct();
        $this->assertSame($sepidar->id, $product->category_id);

        $product->update(['category_id' => $cloud->id]);
        $this->seed(SepidarEducationalProductSeeder::class);
        $this->assertSame($sepidar->id, $product->fresh()->category_id);

        $groups = collect(app(PublicMenuService::class)->megaMenuGroups())->keyBy('title');
        $urls = collect($groups['سپیدار']['items'])->pluck('url');
        $this->assertTrue($urls->contains(route('products.show', ['slug' => $product->slug])));
        $this->assertFalse(collect($groups->get('سپیدار ابری')['items'] ?? [])->contains(
            fn ($item) => $item['url'] === route('products.show', ['slug' => $product->slug])
        ));
    }

    public function test_seeder_does_not_overwrite_an_existing_product(): void
    {
        $product = $this->seedProduct();
        $product->update(['name' => 'عنوان مدیر', 'base_price' => 1500000, 'is_active' => false]);

        $this->seed(SepidarEducationalProductSeeder::class);

        $product->refresh();
        $this->assertSame('عنوان مدیر', $product->name);
        $this->assertSame(0, bccomp('1500000.00', (string) $product->base_price, 2));
        $this->assertFalse($product->is_active);
        $this->assertSame(1, Product::query()->where('slug', SepidarEducationalProductSeeder::SLUG)->count());
    }
}
