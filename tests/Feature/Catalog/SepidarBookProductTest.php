<?php

namespace Tests\Feature\Catalog;

use App\Helpers\FormatHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Catalog\Database\Seeders\SepidarBookProductSeeder;
use Packages\Catalog\Database\Seeders\SepidarEducationalProductSeeder;
use Packages\Catalog\Http\Livewire\ProductList;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use Packages\Sales\Services\CheckoutService;
use Packages\Site\Services\PublicMenuService;
use Tests\TestCase;

class SepidarBookProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_page_shows_the_physical_price_and_sits_under_the_educational_edition(): void
    {
        ProductCategory::query()->create([
            'name' => 'نرم‌افزارهای حسابداری سپیدار',
            'slug' => 'sepidar-accounting',
            'menu_title' => 'سپیدار',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->seed(SepidarEducationalProductSeeder::class);
        $this->seed(SepidarBookProductSeeder::class);

        $book = Product::query()->where('slug', SepidarBookProductSeeder::SLUG)->firstOrFail();
        $educational = Product::query()->where('slug', SepidarEducationalProductSeeder::SLUG)->firstOrFail();

        $this->assertTrue($book->show_in_menu);
        $this->assertSame($educational->category_id, $book->category_id);
        $this->assertSame($educational->sort_order + 1, $book->sort_order);
        $this->assertSame(0, bccomp('650000.00', (string) $book->base_price, 2));

        $quote = app(CheckoutService::class)->quoteFixed($book);
        $this->assertSame(0, bccomp('65000.00', $quote['tax_amount'], 2));
        $this->assertSame(0, bccomp('715000.00', $quote['total'], 2));

        $this->get(route('products.show', ['slug' => $book->slug]))
            ->assertOk()
            ->assertSee('کتاب آموزش نرم‌افزار سپیدار')
            ->assertSee('کتاب آموزشی سپیدار سیستم')
            ->assertSee('سرفصل‌های آموزشی')
            ->assertSee('سیستم حسابداری و ثبت اسناد مالی')
            ->assertSee(FormatHelper::faMoney(650000))
            ->assertSee(FormatHelper::faMoney(715000))
            ->assertSee('سامانه مودیان')
            ->assertDontSee('نسخه آموزشی · قیمت ثابت')
            ->assertDontSee('sepidarsystem.com', false);

        $labels = collect(app(PublicMenuService::class)->megaMenuGroups())
            ->firstWhere('title', 'سپیدار')['items'];
        $labels = collect($labels)->pluck('label')->all();
        $educationalIndex = array_search('نسخه آموزشی سپیدار', $labels, true);
        $bookIndex = array_search('کتاب سپیدار', $labels, true);

        $this->assertNotFalse($educationalIndex);
        $this->assertSame($educationalIndex + 1, $bookIndex);
    }

    public function test_admin_description_uses_the_rich_editor_and_public_page_keeps_safe_html(): void
    {
        $this->seed(SepidarBookProductSeeder::class);
        $book = Product::query()->where('slug', SepidarBookProductSeeder::SLUG)->firstOrFail();

        Livewire::test(ProductList::class)
            ->call('openForm', $book->id)
            ->assertSee('kp-rich-editor', false)
            ->set('description', '<p>متن <strong>کتاب</strong></p><script>alert(1)</script>')
            ->call('saveProduct')
            ->assertHasNoErrors();

        $book->refresh();
        $this->assertStringContainsString('<strong>کتاب</strong>', (string) $book->description);
        $this->assertStringNotContainsString('script', strtolower((string) $book->description));

        $this->get(route('products.show', ['slug' => $book->slug]))
            ->assertOk()
            ->assertSee('<strong>کتاب</strong>', false)
            ->assertDontSee('alert(1)', false);
    }

    public function test_seeder_does_not_overwrite_an_existing_book(): void
    {
        $this->seed(SepidarBookProductSeeder::class);
        $book = Product::query()->where('slug', SepidarBookProductSeeder::SLUG)->firstOrFail();
        $book->update([
            'name' => 'عنوان مدیر',
            'base_price' => 500000,
            'is_active' => false,
            'show_in_menu' => false,
            'description' => 'متن قدیمی',
            'specifications' => ['eyebrow' => 'قدیمی'],
        ]);

        $this->seed(SepidarBookProductSeeder::class);

        $book->refresh();
        $this->assertSame('عنوان مدیر', $book->name);
        $this->assertSame(0, bccomp('500000.00', (string) $book->base_price, 2));
        $this->assertFalse($book->is_active);
        $this->assertFalse($book->show_in_menu);
        $this->assertStringContainsString('سرفصل‌های آموزشی کتاب', (string) $book->description);
        $this->assertSame('کتاب آموزشی سپیدار سیستم', $book->specifications['eyebrow'] ?? null);
        $this->assertSame(1, Product::query()->where('slug', SepidarBookProductSeeder::SLUG)->count());
    }
}
