<?php

namespace Tests\Feature\Marketer;

use Packages\Marketing\Models\Company;
use Packages\Customers\Models\Customer;
use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Catalog\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Packages\Marketing\Services\MarketerNegotiationService;
use Packages\Marketing\Services\MarketerOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketerNegotiationModelTest extends TestCase
{
    use RefreshDatabase;

    private User $marketer;

    private User $other;

    private Product $sepidar;

    private Product $dasht;

    private Product $cloud;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->create(['role_name' => 'بازاریاب', 'role_type' => 'marketer']);
        $this->marketer = $this->makeApprovedMarketer('09121115501');
        $this->other = $this->makeApprovedMarketer('09121115502');

        $this->sepidar = $this->makeProduct('سپیدار', Product::CALCULATOR_MODULE);
        $this->dasht = $this->makeProduct('دشت', Product::CALCULATOR_DASHT);
        $this->cloud = $this->makeProduct('سپیدار ابری', Product::CALCULATOR_CLOUD);
    }

    public function test_create_negotiation_with_three_companies(): void
    {
        $negotiation = app(MarketerNegotiationService::class)->create(
            $this->marketer,
            ['first_name' => 'رضا', 'last_name' => 'آزادی', 'mobile' => '09123335501'],
            ['status' => MarketerNegotiation::STATUS_IN_PROGRESS, 'notes' => 'جلسه اول'],
            [
                ['name' => 'شرکت اول', 'company_national_id' => '10100000001'],
                ['name' => 'شرکت دوم', 'company_national_id' => '10100000002'],
                ['name' => 'شرکت سوم', 'company_national_id' => '10100000003'],
            ],
        );

        $this->assertSame(3, $negotiation->companies()->count());
        $this->assertSame($this->marketer->id, $negotiation->marketer_user_id);
        $this->assertDatabaseHas('customers', ['id' => $negotiation->customer_id, 'marketer_user_id' => $this->marketer->id]);
    }

    public function test_orders_for_different_companies_same_negotiation(): void
    {
        $service = app(MarketerNegotiationService::class);
        $orders = app(MarketerOrderService::class);

        $negotiation = $service->create(
            $this->marketer,
            ['first_name' => 'سارا', 'mobile' => '09123335502'],
            ['notes' => 'چند شرکت'],
            [
                ['name' => 'شرکت الف', 'company_national_id' => '10200000001'],
                ['name' => 'شرکت ب', 'company_national_id' => '10200000002'],
            ],
        );

        $companies = $negotiation->companies()->orderBy('companies.id')->get();
        $order1 = $orders->createDraft($this->marketer, $negotiation, $companies[0], $this->sepidar);
        $order2 = $orders->createDraft($this->marketer, $negotiation, $companies[1], $this->dasht);
        $order3 = $orders->createDraft($this->marketer, $negotiation, $companies[0], $this->cloud);

        $this->assertSame($companies[0]->id, (int) $order1->company_id);
        $this->assertSame($companies[1]->id, (int) $order2->company_id);
        $this->assertSame($companies[0]->id, (int) $order3->company_id);
        $this->assertSame($negotiation->id, (int) $order1->negotiation_id);
        $this->assertCount(3, MarketerOrder::query()->where('negotiation_id', $negotiation->id)->get());
    }

    public function test_cannot_attach_foreign_company_to_order(): void
    {
        $service = app(MarketerNegotiationService::class);
        $orders = app(MarketerOrderService::class);

        $negoA = $service->create(
            $this->marketer,
            ['first_name' => 'مالک', 'mobile' => '09123335503'],
            [],
            [['name' => 'شرکت مالک', 'company_national_id' => '10300000001']],
        );
        $negoB = $service->create(
            $this->other,
            ['first_name' => 'دیگر', 'mobile' => '09123335504'],
            [],
            [['name' => 'شرکت دیگر', 'company_national_id' => '10300000002']],
        );

        $foreignCompany = $negoB->companies()->first();

        $this->expectException(ValidationException::class);
        $orders->createDraft($this->marketer, $negoA, $foreignCompany, $this->sepidar);
    }

    public function test_cannot_order_on_foreign_negotiation(): void
    {
        $service = app(MarketerNegotiationService::class);
        $orders = app(MarketerOrderService::class);

        $nego = $service->create(
            $this->marketer,
            ['first_name' => 'خصوصی', 'mobile' => '09123335505'],
            [],
            [['name' => 'شرکت خصوصی']],
        );

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $orders->createDraft($this->other, $nego, $nego->companies()->first(), $this->sepidar);
    }

    public function test_cannot_create_order_without_company_on_negotiation(): void
    {
        $negotiation = MarketerNegotiation::query()->create([
            'customer_id' => Customer::query()->create([
                'full_name' => 'بدون شرکت',
                'first_name' => 'بدون',
                'marketer_user_id' => $this->marketer->id,
                'status' => Customer::STATUS_ACTIVE,
                'source' => Customer::SOURCE_MARKETER,
            ])->id,
            'marketer_user_id' => $this->marketer->id,
            'status' => MarketerNegotiation::STATUS_NEW,
            'source' => Customer::SOURCE_MARKETER,
        ]);

        $orphanCompany = Company::query()->create(['name' => 'شرکت یتیم']);

        $this->expectException(ValidationException::class);
        app(MarketerOrderService::class)->createDraft(
            $this->marketer,
            $negotiation,
            $orphanCompany,
            $this->sepidar,
        );
    }

    private function makeProduct(string $name, string $calculator): Product
    {
        return Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(),
            'calculator_type' => $calculator,
            'price_type' => Product::PRICE_FIXED,
            'is_active' => true,
            'publish_status' => Product::PUBLISH_PUBLISHED,
        ]);
    }

    private function makeApprovedMarketer(string $phone): User
    {
        $user = User::factory()->create(['phone' => $phone]);
        UserRole::create([
            'user_id' => $user->id,
            'role_id' => Role::where('role_type', 'marketer')->first()->id,
        ]);
        MarketerProfile::create([
            'user_id' => $user->id,
            'status' => MarketerProfile::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        return $user;
    }
}
