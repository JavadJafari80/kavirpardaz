<?php

namespace Tests\Feature\Public;

use App\Livewire\Public\CatalogSearchPage;
use App\Livewire\Public\HeaderSearch;
use Packages\Catalog\Models\Product;
use Packages\Store\Models\StoreProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HeaderSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_layout_renders_new_header_parts(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('kpaHeader', false)
            ->assertSee('kpa-sh-search', false)
            ->assertSee('kpa-app-header', false)
            ->assertSee('kpa-app-tabs', false)
            ->assertSee('نام محصول یا نرم‌افزار موردنظر را جستجو کنید')
            ->assertSee('فروشگاه')
            ->assertDontSee('فروشگاه سخت‌افزار')
            ->assertSee('دسته‌بندی')
            ->assertSee('سبد خرید')
            ->assertSee('حساب من')
            ->assertDontSee('انتخاب دسته‌بندی');
    }

    public function test_browse_page_renders_category_shell(): void
    {
        $this->get(route('browse'))
            ->assertOk()
            ->assertSee('kpa-app-browse', false)
            ->assertSee('kpa-app-browse__split', false)
            ->assertSee('kpa-app-tabs', false)
            ->assertSee('دسته‌بندی');
    }

    public function test_header_search_finds_software_product(): void
    {
        Product::query()->create([
            'name' => 'سپیدار ویژه تست',
            'slug' => 'sepidar-test-hdr',
            'type' => Product::TYPE_SOFTWARE,
            'is_active' => true,
            'sort_order' => 1,
            'base_price' => 1500000,
        ]);

        Livewire::test(HeaderSearch::class)
            ->set('q', 'سپیدار')
            ->assertSet('open', true)
            ->assertSee('سپیدار ویژه تست')
            ->assertSee('1,500,000 تومان')
            ->assertDontSee(route('shop.index', ['q' => 'سپیدار'], false));
    }

    public function test_header_search_finds_hardware_product(): void
    {
        StoreProduct::query()->create([
            'name' => 'اسکنر اداری تست',
            'slug' => 'scanner-test-hdr',
            'sku' => 'SCN-HDR-1',
            'publish_status' => StoreProduct::PUBLISH_PUBLISHED,
            'show_in_shop' => true,
            'regular_price' => 100000,
            'stock_status' => StoreProduct::STOCK_IN,
        ]);

        Livewire::test(HeaderSearch::class)
            ->set('q', 'اسکنر')
            ->assertSet('open', true)
            ->assertSee('اسکنر اداری تست')
            ->assertSee('100,000 تومان')
            ->assertSee('موجود');
    }

    public function test_header_search_searches_all_without_category_filter(): void
    {
        Product::query()->create([
            'name' => 'دشت فروشگاهی تست',
            'slug' => 'dasht-test-hdr',
            'type' => Product::TYPE_SOFTWARE,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        StoreProduct::query()->create([
            'name' => 'لپ‌تاپ اداری تست',
            'slug' => 'laptop-test-hdr',
            'sku' => 'LP-HDR-1',
            'publish_status' => StoreProduct::PUBLISH_PUBLISHED,
            'show_in_shop' => true,
            'regular_price' => 25000000,
            'stock_status' => StoreProduct::STOCK_IN,
        ]);

        Livewire::test(HeaderSearch::class)
            ->set('q', 'تست')
            ->assertSet('open', true)
            ->assertSee('دشت فروشگاهی تست')
            ->assertSee('لپ‌تاپ اداری تست');
    }

    public function test_typing_does_not_redirect_to_shop(): void
    {
        Product::query()->create([
            'name' => 'سپیدار شرکتی',
            'slug' => 'sepidar-co',
            'type' => Product::TYPE_SOFTWARE,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Livewire::test(HeaderSearch::class)
            ->set('q', 'سپیدار')
            ->assertSet('open', true)
            ->assertNoRedirect();
    }

    public function test_enter_goes_to_unified_catalog_search(): void
    {
        Livewire::test(HeaderSearch::class)
            ->set('q', 'سپیدار')
            ->call('goToAllResults')
            ->assertRedirect(route('catalog.search', ['q' => 'سپیدار']));
    }

    public function test_unified_catalog_search_page_lists_software_and_hardware(): void
    {
        Product::query()->create([
            'name' => 'سپیدار صفحه جستجو',
            'slug' => 'sepidar-page',
            'type' => Product::TYPE_SOFTWARE,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        StoreProduct::query()->create([
            'name' => 'لپ‌تاپ صفحه جستجو',
            'slug' => 'laptop-page',
            'sku' => 'LP-PAGE',
            'publish_status' => StoreProduct::PUBLISH_PUBLISHED,
            'show_in_shop' => true,
            'regular_price' => 1000,
            'stock_status' => StoreProduct::STOCK_IN,
        ]);

        Livewire::test(CatalogSearchPage::class)
            ->set('q', 'صفحه جستجو')
            ->assertSee('سپیدار صفحه جستجو')
            ->assertSee('لپ‌تاپ صفحه جستجو');
    }

    public function test_header_search_shows_empty_message(): void
    {
        Livewire::test(HeaderSearch::class)
            ->set('q', 'چیزی‌که‌نیستxyz')
            ->assertSet('open', true)
            ->assertSee('محصولی با این عبارت پیدا نشد.');
    }

    public function test_header_search_ignores_inactive_products(): void
    {
        Product::query()->create([
            'name' => 'سپیدار غیرفعال',
            'slug' => 'sepidar-off',
            'type' => Product::TYPE_SOFTWARE,
            'is_active' => false,
            'sort_order' => 1,
        ]);

        StoreProduct::query()->create([
            'name' => 'مانیتور مخفی',
            'slug' => 'monitor-hidden',
            'sku' => 'MON-H',
            'publish_status' => StoreProduct::PUBLISH_DRAFT,
            'show_in_shop' => false,
            'regular_price' => 1000,
        ]);

        Livewire::test(HeaderSearch::class)
            ->set('q', 'سپیدار')
            ->assertDontSee('سپیدار غیرفعال')
            ->set('q', 'مانیتور')
            ->assertSee('محصولی با این عبارت پیدا نشد.');
    }
}
