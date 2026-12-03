<?php

namespace Tests\Feature;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use Packages\Customers\Models\Customer;
use Packages\Catalog\Models\Discount;
use Packages\Customers\Models\Lead;
use Packages\Sales\Models\Order;
use Packages\Catalog\Models\PriceList;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductPrice;
use Packages\Sales\Models\Quote;
use App\Models\Role;
use Packages\Catalog\Models\TaxRate;
use App\Models\User;
use Packages\Catalog\Services\ProductCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokePagesTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithAccess(array $links): User
    {
        $role = Role::create(['role_name' => 'مدیر تست', 'role_type' => 'admin']);
        $section = AdminSection::create(['name' => 'بخش تست', 'icon' => 'fas fa-box']);

        foreach ($links as $link) {
            $subsection = AdminSubsection::create([
                'name' => 'زیرمنو '.$link,
                'link' => $link,
                'icon' => 'fas fa-tag',
                'section_id' => $section->id,
            ]);
            $subsection->roles()->attach($role->id);
        }

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    public function test_public_product_pages_redirect_to_calculators(): void
    {
        $catalog = app(ProductCatalogService::class);

        $category = $catalog->createCategory([
            'name' => 'دسته تست',
            'slug' => 'test-category',
            'is_active' => true,
        ]);

        $product = $catalog->createProduct([
            'category_id' => $category->id,
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'محصول تست',
            'slug' => 'test-product',
            'base_price' => 100000,
            'is_active' => true,
        ]);

        // The listing/category pages are gone from the public UX and redirect home.
        $this->get(route('products.index'))
            ->assertRedirect(route('home'), 301);
        $this->get(route('products.category', ['slug' => $category->slug]))
            ->assertRedirect(route('home'), 301);

        // A product without a pricing plan redirects home too.
        $this->get(route('products.show', ['slug' => $product->slug]))
            ->assertRedirect(route('home'));

        // A product with an active plan redirects to its calculator.
        $tax = \Packages\Catalog\Models\TaxRate::create([
            'name' => 'مالیات تست',
            'rate' => 10,
            'effective_from' => now()->toDateString(),
            'is_active' => true,
        ]);

        \Packages\Pricing\Models\PricingPlan::create([
            'product_id' => $product->id,
            'tax_rate_id' => $tax->id,
            'name' => 'طرح تست',
            'slug' => 'test-product-plan',
            'currency' => 'تومان',
            'is_active' => true,
        ]);

        $this->get(route('products.show', ['slug' => $product->slug]))
            ->assertRedirect(route('products.price', ['slug' => $product->slug]), 301);
        $this->get(route('products.price', ['slug' => $product->slug]))->assertOk();
    }

    public function test_mega_menu_groups_feed_from_catalog(): void
    {
        $catalog = app(ProductCatalogService::class);

        $category = $catalog->createCategory([
            'name' => 'دسته مگامنو',
            'menu_title' => 'گروه منو',
            'slug' => 'mega-category',
            'is_active' => true,
        ]);

        $product = $catalog->createProduct([
            'category_id' => $category->id,
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'محصول منو',
            'menu_title' => 'عنوان منویی',
            'show_in_menu' => true,
            'slug' => 'mega-product',
            'is_active' => true,
        ]);

        \Packages\Pricing\Models\PricingPlan::create([
            'product_id' => $product->id,
            'name' => 'طرح منو',
            'slug' => 'mega-plan',
            'currency' => 'تومان',
            'is_active' => true,
        ]);

        $groups = app(\Packages\Site\Services\PublicMenuService::class)->megaMenuGroups();

        $this->assertCount(1, $groups);
        $this->assertSame('گروه منو', $groups[0]['title']);
        $this->assertSame('عنوان منویی', $groups[0]['items'][0]['label']);
        $this->assertStringContainsString('/products/mega-product/price', $groups[0]['items'][0]['url']);

        // Hiding the product removes it from the menu.
        $product->update(['show_in_menu' => false]);
        $this->assertSame([], app(\Packages\Site\Services\PublicMenuService::class)->megaMenuGroups());
    }

    public function test_admin_crm_pages_render(): void
    {
        $admin = $this->adminWithAccess([
            '/admin/crm/customers',
            '/admin/crm/leads',
            '/admin/crm/quotes',
            '/admin/crm/orders',
            '/admin/crm/payments',
        ]);

        $customer = Customer::create([
            'full_name' => 'مشتری تست',
            'type' => Customer::TYPE_INDIVIDUAL,
            'status' => Customer::STATUS_ACTIVE,
        ]);

        Lead::create([
            'full_name' => 'لید تست',
            'source' => Lead::SOURCE_MANUAL,
            'status' => Lead::STATUS_NEW,
            'priority' => Lead::PRIORITY_MEDIUM,
        ]);

        $quote = Quote::create([
            'quote_number' => 'Q-TEST-001',
            'customer_name' => $customer->full_name,
            'status' => Quote::STATUS_DRAFT,
            'subtotal' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '0.00',
            'created_by' => $admin->id,
        ]);

        $order = Order::create([
            'order_number' => 'O-TEST-001',
            'customer_id' => $customer->id,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_UNPAID,
            'fulfillment_status' => Order::FULFILLMENT_PENDING,
            'subtotal' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '0.00',
            'paid_amount' => '0.00',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.crm.customers'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.crm.customers.show', $customer))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.crm.leads'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.crm.quotes'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.crm.quotes.show', $quote))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.crm.orders'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.crm.orders.show', $order))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.crm.payments'))
            ->assertOk();
    }

    public function test_admin_catalog_pages_render(): void
    {
        $admin = $this->adminWithAccess([
            '/admin/catalog/categories',
            '/admin/catalog/products',
            '/admin/catalog/attributes',
            '/admin/catalog/packages',
            '/admin/catalog/dependencies',
            '/admin/catalog/prices',
            '/admin/catalog/discounts',
            '/admin/catalog/tax-rates',
            '/admin/catalog/price-history',
            '/admin/catalog/pricing-plans',
        ]);

        $product = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'محصول تاریخ‌دار',
            'slug' => 'dated-product',
            'base_price' => 100000,
            'is_active' => true,
        ]);

        $priceList = PriceList::create([
            'name' => 'فهرست تست',
            'slug' => 'test-price-list',
            'is_default' => true,
            'is_active' => true,
        ]);

        ProductPrice::create([
            'price_list_id' => $priceList->id,
            'product_id' => $product->id,
            'amount' => 120000,
            'effective_from' => now()->toDateString(),
            'effective_to' => now()->addMonth()->toDateString(),
        ]);

        Discount::create([
            'code' => 'TEST10',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'effective_from' => now()->toDateString(),
            'effective_to' => now()->addMonth()->toDateString(),
            'is_active' => true,
        ]);

        TaxRate::create([
            'name' => 'مالیات تست',
            'rate' => 9,
            'effective_from' => now()->toDateString(),
            'effective_to' => now()->addMonth()->toDateString(),
            'is_active' => true,
        ]);

        foreach ([
            'catalog.categories',
            'catalog.products',
            'catalog.attributes',
            'catalog.packages',
            'catalog.dependencies',
            'catalog.prices',
            'catalog.discounts',
            'catalog.tax-rates',
            'catalog.price-history',
            'catalog.pricing-plans',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    public function test_public_pricing_and_contact_pages_render(): void
    {
        $this->get(route('pricing'))->assertOk();
        $this->get(route('contact'))->assertOk();
        $this->get(route('about'))->assertOk();
        $this->get(route('services'))->assertOk();
    }

    public function test_admin_panel_pages_render(): void
    {
        $admin = $this->adminWithAccess([
            '/admin/dashboard',
            '/admin/users',
            '/admin/roles',
            '/admin/settings',
            '/admin/activity-logs',
            '/admin/menus',
            '/admin/profile',
        ]);

        foreach ([
            'admin.dashboard',
            'admin.users.index',
            'admin.roles.index',
            'admin.settings.index',
            'admin.activity-logs',
            'admin.menus',
            'admin.profile',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }
}
