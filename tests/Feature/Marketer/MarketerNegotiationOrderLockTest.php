<?php

namespace Tests\Feature\Marketer;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Packages\Catalog\Models\Product;
use Packages\Marketing\Http\Livewire\Panel\CustomerShow;
use Packages\Marketing\Http\Livewire\Panel\CustomersIndex;
use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Marketing\Services\MarketerNegotiationService;
use Packages\Marketing\Services\MarketerOrderService;
use Tests\TestCase;

class MarketerNegotiationOrderLockTest extends TestCase
{
    use RefreshDatabase;

    private User $marketer;

    private Product $product;

    private Product $otherProduct;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->create(['role_name' => 'بازاریاب', 'role_type' => 'marketer']);
        $this->marketer = $this->makeApprovedMarketer('09121117701');
        $this->product = $this->makeProduct('سپیدار قفل');
        $this->otherProduct = $this->makeProduct('دشت قفل');
    }

    public function test_second_order_on_same_negotiation_is_rejected(): void
    {
        [$negotiation, $company] = $this->makeNegotiation();
        $orders = app(MarketerOrderService::class);

        $orders->createDraft($this->marketer, $negotiation, $company, $this->product);

        $this->expectException(ValidationException::class);
        $orders->createDraft($this->marketer, $negotiation, $company, $this->otherProduct);
    }

    public function test_find_or_create_draft_resumes_the_only_draft(): void
    {
        [$negotiation, $company] = $this->makeNegotiation();
        $orders = app(MarketerOrderService::class);

        $first = $orders->findOrCreateDraft($this->marketer, $negotiation, $company, $this->product);
        $second = $orders->findOrCreateDraft($this->marketer, $negotiation, $company, $this->otherProduct);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, MarketerOrder::query()->where('negotiation_id', $negotiation->id)->count());
    }

    public function test_submitted_order_locks_negotiation_edit_and_company_changes(): void
    {
        [$negotiation, $company] = $this->makeNegotiation();
        $this->submitOrder($negotiation, $company);

        $negotiation->refresh()->load('orders');
        $this->assertFalse($negotiation->canMarketerEdit());
        $this->assertFalse($negotiation->canCreateOrder());

        $service = app(MarketerNegotiationService::class);

        try {
            $service->update($negotiation, $this->marketer, ['notes' => 'نباید ذخیره شود']);
            $this->fail('ویرایش مذاکره پس از ارسال سفارش باید رد شود.');
        } catch (ValidationException $e) {
            $this->assertSame(
                'پس از ارسال سفارش برای مدیر، امکان ویرایش این مذاکره وجود ندارد.',
                $e->errors()['negotiation'][0]
            );
        }

        $this->expectException(ValidationException::class);
        $service->attachCompany($negotiation, $this->marketer, ['name' => 'شرکت جدید قفل']);
    }

    public function test_draft_order_still_allows_negotiation_edit(): void
    {
        [$negotiation, $company] = $this->makeNegotiation();
        app(MarketerOrderService::class)->createDraft($this->marketer, $negotiation, $company, $this->product);

        $negotiation->refresh()->load('orders');
        $this->assertTrue($negotiation->canMarketerEdit());
        $this->assertFalse($negotiation->canCreateOrder());

        $updated = app(MarketerNegotiationService::class)->update(
            $negotiation,
            $this->marketer,
            ['notes' => 'ویرایش پیش‌نویس مجاز است'],
        );

        $this->assertSame('ویرایش پیش‌نویس مجاز است', $updated->notes);
    }

    public function test_create_order_page_redirects_when_negotiation_already_has_order(): void
    {
        [$negotiation, $company] = $this->makeNegotiation();
        $draft = app(MarketerOrderService::class)->createDraft($this->marketer, $negotiation, $company, $this->product);

        $this->actingAs($this->marketer)
            ->get(route('marketer.orders.create', $negotiation))
            ->assertRedirect(route('marketer.orders.edit', $draft));

        $submitted = $this->submitExisting($draft);

        $this->actingAs($this->marketer)
            ->get(route('marketer.orders.create', $negotiation))
            ->assertRedirect(route('marketer.negotiations.show', $negotiation));

        $this->assertSame(MarketerOrder::STATUS_SUBMITTED, $submitted->status);
        $this->assertSame(1, MarketerOrder::query()->where('negotiation_id', $negotiation->id)->count());
    }

    public function test_negotiation_show_hides_create_order_and_add_company_after_submit(): void
    {
        [$negotiation, $company] = $this->makeNegotiation();
        $this->submitOrder($negotiation, $company);

        $this->actingAs($this->marketer)
            ->get(route('marketer.negotiations.show', $negotiation))
            ->assertOk()
            ->assertDontSee('ثبت سفارش', false)
            ->assertDontSee('افزودن شرکت', false);
    }

    public function test_edit_form_is_blocked_after_order_is_sent_to_admin(): void
    {
        [$negotiation, $company] = $this->makeNegotiation();
        $this->submitOrder($negotiation, $company);

        Livewire::actingAs($this->marketer)
            ->test(CustomersIndex::class)
            ->call('openEditForm', $negotiation->id)
            ->assertSet('showForm', false)
            ->assertSet('lockError', 'پس از ارسال سفارش برای مدیر، امکان ویرایش این مذاکره وجود ندارد.');
    }

    public function test_company_form_is_blocked_after_order_is_sent_to_admin(): void
    {
        [$negotiation, $company] = $this->makeNegotiation();
        $this->submitOrder($negotiation, $company);

        Livewire::actingAs($this->marketer)
            ->test(CustomerShow::class, ['negotiation' => $negotiation])
            ->call('openCompanyForm')
            ->assertSet('showCompanyForm', false)
            ->assertSet('lockError', 'پس از ارسال سفارش برای مدیر، امکان ویرایش این مذاکره وجود ندارد.');
    }

    public function test_order_wizard_does_not_list_negotiations_that_already_have_orders(): void
    {
        [$open] = $this->makeNegotiation('09123337711', 'مشتری آزاد');
        [$locked, $company] = $this->makeNegotiation('09123337712', 'مشتری قفل');
        $this->submitOrder($locked, $company);

        $this->actingAs($this->marketer)
            ->get(route('marketer.orders.create'))
            ->assertOk()
            ->assertSee('مشتری آزاد', false)
            ->assertDontSee('مشتری قفل', false);

        $this->assertTrue($open->fresh()->canCreateOrder());
    }

    /**
     * @return array{0: MarketerNegotiation, 1: \Packages\Marketing\Models\Company}
     */
    private function makeNegotiation(string $mobile = '09123337701', string $firstName = 'قفل'): array
    {
        $negotiation = app(MarketerNegotiationService::class)->create(
            $this->marketer,
            ['first_name' => $firstName, 'mobile' => $mobile],
            ['negotiation_date' => now()->toDateString(), 'notes' => 'مذاکره قفل'],
            [['name' => 'شرکت '.$firstName, 'company_national_id' => substr($mobile, -10)]],
        );

        return [$negotiation, $negotiation->companies()->firstOrFail()];
    }

    private function submitOrder(MarketerNegotiation $negotiation, $company): MarketerOrder
    {
        $order = app(MarketerOrderService::class)->createDraft(
            $this->marketer,
            $negotiation,
            $company,
            $this->product,
        );

        return $this->submitExisting($order);
    }

    private function submitExisting(MarketerOrder $order): MarketerOrder
    {
        $order->update([
            'selection_snapshot' => ['plan_slug' => 'demo', 'calculation' => ['items' => [['name' => 'x']]]],
            'final_amount' => '1000000',
        ]);

        return app(MarketerOrderService::class)->submit($order->fresh(), $this->marketer);
    }

    private function makeProduct(string $name): Product
    {
        return Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(),
            'calculator_type' => Product::CALCULATOR_MODULE,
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
