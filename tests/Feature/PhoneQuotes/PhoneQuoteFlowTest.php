<?php

namespace Tests\Feature\PhoneQuotes;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Sales\Models\Quote;
use App\Models\Role;
use App\Models\User;
use Packages\Sales\Services\PhoneQuotes\PhoneQuoteService;
use Packages\Catalog\Database\Seeders\CatalogDemoSeeder;
use Packages\Pricing\Database\Seeders\PricingPlanDemoSeeder;
use Packages\Pricing\Database\Seeders\PricingSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Packages\Sales\Jobs\SendPhoneQuoteSms;
use Tests\TestCase;

class PhoneQuoteFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogDemoSeeder::class);
        $this->seed(PricingPlanDemoSeeder::class);
        $this->seed(PricingSystemSeeder::class);
    }

    public function test_issue_phone_quote_and_public_view(): void
    {
        Queue::fake();

        $plan = PricingPlan::query()->where('is_active', true)->whereHas('product', function ($q) {
            $q->whereIn('calculator_type', [Product::CALCULATOR_MODULE, Product::CALCULATOR_DASHT]);
        })->first();

        $this->assertNotNull($plan);

        $family = $plan->product?->calculator_type === Product::CALCULATOR_DASHT
            ? Quote::FAMILY_DASHT
            : Quote::FAMILY_SEPIDAR;

        $user = $this->makeSupportUser();
        $service = app(PhoneQuoteService::class);

        // فقط ماژول‌های پیش‌فرض/بدون پیش‌نیاز — منطق وابستگی ModulePricingService اعمال می‌شود.
        $moduleIds = $plan->modules()
            ->where('is_active', true)
            ->get()
            ->filter(fn ($m) => method_exists($m, 'isSelectedByDefault') && $m->isSelectedByDefault())
            ->pluck('id')
            ->all();

        $result = $service->issue([
            'software_family' => $family,
            'plan_slug' => $plan->slug,
            'module_ids' => $moduleIds,
            'option_quantities' => [],
            'customer_name' => 'علی پشتیبانی',
            'customer_phone' => '09121234567',
            'customer_company' => 'شرکت تست',
            'valid_days' => 7,
        ], $user, false);

        $quote = $result['quote'];
        $token = $result['plain_token'];

        $this->assertTrue($quote->isPhoneSupport());
        $this->assertSame(Quote::STATUS_SENT, $quote->status);
        $this->assertNotNull($quote->public_token_hash);
        $this->assertSame(hash('sha256', $token), $quote->public_token_hash);

        $this->get(route('phone-quote.show', ['token' => $token]))
            ->assertOk()
            ->assertSee($quote->quote_number)
            ->assertSee('تأیید و پرداخت آنلاین');

        $service->queueSms($quote, $user);
        Queue::assertPushed(SendPhoneQuoteSms::class);
    }

    public function test_invalid_token_returns_404(): void
    {
        $this->get(route('phone-quote.show', ['token' => 'not-a-real-token-value-123456']))
            ->assertNotFound();
    }

    private function makeSupportUser(): User
    {
        $role = Role::create(['role_name' => 'پشتیبان', 'role_type' => 'admin']);
        $section = AdminSection::create(['name' => 'پیش‌فاکتور تلفنی', 'icon' => 'fas fa-headset']);
        $sub = AdminSubsection::create([
            'name' => 'همه',
            'link' => '/admin/phone-quotes',
            'icon' => 'fas fa-list',
            'section_id' => $section->id,
        ]);
        $sub->roles()->attach($role->id);

        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }
}
