<?php

namespace Tests\Feature\SoftwareDocuments;

use App\Models\User;
use App\Services\SoftwareDocuments\InstantProformaService;
use App\Services\SoftwareDocuments\SoftwareDocumentDataBuilder;
use App\Services\SoftwareDocuments\SoftwareDocumentRenderer;
use App\Support\SoftwareDocuments\CalculationItemMapper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Packages\Catalog\Models\Product;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingOption;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\TaxRate;
use Packages\Pricing\Services\ModulePricingService;
use Packages\Sales\Services\CheckoutService;
use Tests\TestCase;

class LineDiscountDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function makePlan(): array
    {
        User::factory()->create();

        $product = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سپیدار تست سند',
            'slug' => 'sepidar-doc-discount',
            'base_price' => 0,
            'is_active' => true,
        ]);

        $tax = TaxRate::create([
            'name' => 'مالیات بر ارزش افزوده ۱۰٪',
            'rate' => 10,
            'effective_from' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        $plan = PricingPlan::create([
            'product_id' => $product->id,
            'tax_rate_id' => $tax->id,
            'name' => 'طرح تست سند',
            'slug' => 'doc-discount-plan',
            'currency' => 'ریال',
            'base_price' => 0,
            'discount_percent' => 0,
            'promo_is_active' => false,
            'concurrent_discount_percent' => 0,
            'concurrent_discount_amount' => 0,
            'is_active' => true,
        ]);

        $required = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'سیستم اصلی',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 100000000,
            'discount_percent' => 0,
            'is_required' => true,
            'is_active' => true,
        ]);

        $sales = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'فروش',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 200000000,
            'discount_percent' => 0,
            'is_required' => false,
            'is_active' => true,
        ]);

        $users = PricingOption::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'کاربر اضافه',
            'type' => PricingOption::TYPE_FIXED,
            'unit_label' => 'کاربر',
            'unit_price' => 50000000,
            'discount_percent' => 0,
            'min_quantity' => 0,
            'max_quantity' => 10,
            'default_quantity' => 0,
            'is_active' => true,
        ]);

        return compact('product', 'plan', 'required', 'sales', 'users');
    }

    public function test_mapper_stores_list_price_and_line_discount_amount(): void
    {
        $amounts = CalculationItemMapper::toPersistedAmounts([
            'name' => 'فروش',
            'quantity' => 1,
            'unit_price' => '160000000.00',
            'list_price' => '200000000.00',
            'discount_percent' => '20',
            'line_total' => '160000000.00',
        ]);

        $this->assertSame('200000000.00', $amounts['unit_price']);
        $this->assertSame(20, $amounts['discount_percent']);
        $this->assertSame('40000000.00', $amounts['discount_amount']);
        $this->assertSame('160000000.00', $amounts['line_total']);
    }

    public function test_order_and_quote_documents_include_discount_percent_and_amount(): void
    {
        ['plan' => $plan, 'sales' => $sales, 'users' => $users] = $this->makePlan();

        $sales->update(['discount_percent' => 20]);
        $users->update(['discount_percent' => 10]);

        $calculation = app(ModulePricingService::class)->calculate($plan, [$sales->id], [
            $users->id => 2,
        ]);

        $order = app(CheckoutService::class)->createOrder(
            $plan->slug,
            [$sales->id],
            [$users->id => 2],
            null,
            [
                'name' => 'علی محمدی',
                'mobile' => '09123456789',
                'type' => 'individual',
                'national_id' => '0013542419',
                'company' => null,
                'company_national_id' => null,
                'address' => 'کرمان، خیابان شهید بهشتی، پلاک ۱۲',
                'postal_code' => '7613654111',
            ],
            null
        );

        $salesItem = $order->items->firstWhere('product_name_snapshot', 'فروش');
        $usersItem = $order->items->firstWhere('product_name_snapshot', 'کاربر اضافه');

        $this->assertNotNull($salesItem);
        $this->assertSame(20, (int) $salesItem->discount_percent);
        $this->assertSame('200000000.00', (string) $salesItem->unit_price);
        $this->assertSame('40000000.00', (string) $salesItem->discount_amount);
        $this->assertSame('160000000.00', (string) $salesItem->line_total);

        $this->assertNotNull($usersItem);
        $this->assertSame(10, (int) $usersItem->discount_percent);
        $this->assertSame('50000000.00', (string) $usersItem->unit_price);
        $this->assertSame('10000000.00', (string) $usersItem->discount_amount);
        $this->assertSame('90000000.00', (string) $usersItem->line_total);

        $this->get(route('checkout.receipt', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
            'html' => 1,
        ]))
            ->assertOk()
            ->assertSee('مبلغ تخفیف', false)
            ->assertSee('درصد', false);

        $orderHtml = app(SoftwareDocumentRenderer::class)->renderHtml($order);
        $this->assertStringContainsString('مبلغ تخفیف', $orderHtml);
        $this->assertMatchesRegularExpression('/۲۰\s*٪|20\s*٪/u', $orderHtml);
        $this->assertMatchesRegularExpression('/۱۰\s*٪|10\s*٪/u', $orderHtml);

        $quote = app(InstantProformaService::class)->createQuoteFromCalculation($plan, $calculation, [
            'name' => 'علی محمدی',
            'mobile' => '09123456789',
            'email' => 'ali@example.com',
            'company' => null,
        ]);

        $quoteSales = $quote->items->firstWhere('product_name_snapshot', 'فروش');
        $this->assertSame(20, (int) $quoteSales->discount_percent);
        $this->assertSame('40000000.00', (string) $quoteSales->discount_amount);

        $data = app(SoftwareDocumentDataBuilder::class)->fromQuote($quote)->toArray();
        $salesLine = collect($data['lines'])->firstWhere('description', 'فروش');
        $this->assertSame('20', $salesLine['discount_percent']);
        $this->assertSame('40000000.00', $salesLine['discount_amount']);
        $this->assertSame('200000000.00', $salesLine['unit_price']);
        $this->assertSame('160000000.00', $salesLine['line_net']);

        $html = app(SoftwareDocumentRenderer::class)->renderHtml($quote);
        $this->assertStringContainsString('درصد', $html);
        $this->assertStringContainsString('مبلغ تخفیف', $html);
        $this->assertTrue(
            str_contains($html, '۴۰،۰۰۰،۰۰۰') || str_contains($html, '40,000,000'),
            'Expected line discount amount to appear in document HTML.'
        );
    }
}
