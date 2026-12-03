<?php

namespace Tests\Feature\Marketer;

use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Catalog\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Packages\Marketing\Services\MarketerCustomerService;
use Packages\Marketing\Services\MarketerOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketerUxFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $marketer;

    private User $other;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->create(['role_name' => 'بازاریاب', 'role_type' => 'marketer']);

        $this->marketer = $this->makeApprovedMarketer('09121110001');
        $this->other = $this->makeApprovedMarketer('09121110002');

        $this->product = Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سپیدار همکاران سیستم',
            'slug' => 'sepidar-ux-'.uniqid(),
            'calculator_type' => Product::CALCULATOR_MODULE,
            'price_type' => Product::PRICE_FIXED,
            'is_active' => true,
            'publish_status' => Product::PUBLISH_PUBLISHED,
        ]);
    }

    public function test_order_create_wizard_opens_for_owned_negotiation(): void
    {
        $customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'علی',
            'last_name' => 'مذاکره',
            'mobile' => '09123330001',
            'interested_product_id' => $this->product->id,
            'company_name' => 'شرکت علی',
        ]);

        $negotiation = MarketerNegotiation::query()->where('customer_id', $customer->id)->firstOrFail();

        $this->actingAs($this->marketer)
            ->get(route('marketer.orders.create', $negotiation))
            ->assertOk()
            ->assertSee('انتخاب شرکت', false)
            ->assertSee('شرکت علی', false);
    }

    public function test_marketer_cannot_create_order_for_foreign_negotiation(): void
    {
        $customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'مالک',
            'mobile' => '09123330002',
            'interested_product_id' => $this->product->id,
            'company_name' => 'شرکت مالک',
        ]);

        $negotiation = MarketerNegotiation::query()->where('customer_id', $customer->id)->firstOrFail();

        $this->actingAs($this->other)
            ->get(route('marketer.orders.create', $negotiation))
            ->assertForbidden();
    }

    public function test_final_submit_locks_order_and_blocks_edit_route(): void
    {
        $customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'قفل',
            'mobile' => '09123330003',
            'interested_product_id' => $this->product->id,
        ]);

        $orders = app(MarketerOrderService::class);
        $order = $orders->createDraftForCustomer($this->marketer, $customer, $this->product);
        $order->update([
            'is_inquiry' => true,
            'marketer_notes' => 'توضیحات کافی برای استعلام راهکاران و نیاز مشتری',
            'selection_snapshot' => ['type' => 'inquiry', 'notes' => 'ok'],
        ]);

        $submitted = $orders->submit($order->fresh(), $this->marketer);
        $this->assertSame(MarketerOrder::STATUS_SUBMITTED, $submitted->status);
        $this->assertFalse($submitted->canMarketerModify());

        $this->actingAs($this->marketer)
            ->get(route('marketer.orders.edit', $submitted))
            ->assertRedirect(route('marketer.orders.show', $submitted));
    }

    public function test_rejected_order_can_be_reopened_for_edit(): void
    {
        $customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'رد',
            'mobile' => '09123330004',
            'interested_product_id' => $this->product->id,
        ]);

        $orders = app(MarketerOrderService::class);
        $order = $orders->createDraftForCustomer($this->marketer, $customer, $this->product);
        $order->update(['status' => MarketerOrder::STATUS_REJECTED, 'status_reason' => 'ناقص']);

        $reopened = $orders->prepareForMarketerEdit($order->fresh(), $this->marketer);
        $this->assertSame(MarketerOrder::STATUS_DRAFT, $reopened->status);

        $this->actingAs($this->marketer)
            ->get(route('marketer.orders.edit', $reopened))
            ->assertOk();
    }

    public function test_find_or_create_draft_reuses_existing_draft(): void
    {
        $customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'پیش‌نویس',
            'mobile' => '09123330005',
            'interested_product_id' => $this->product->id,
            'company_name' => 'شرکت پیش‌نویس',
        ]);

        $negotiation = MarketerNegotiation::query()->where('customer_id', $customer->id)->firstOrFail();
        $company = $negotiation->companies()->firstOrFail();

        $orders = app(MarketerOrderService::class);
        $first = $orders->findOrCreateDraft($this->marketer, $negotiation, $company, $this->product);
        $second = $orders->findOrCreateDraft($this->marketer, $negotiation, $company, $this->product);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, MarketerOrder::query()->where('negotiation_id', $negotiation->id)->count());
    }

    public function test_negotiations_index_renders_powergrid(): void
    {
        app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'جدول',
            'mobile' => '09123330006',
            'interested_product_id' => $this->product->id,
        ]);

        $this->actingAs($this->marketer)
            ->get(route('marketer.customers'))
            ->assertOk()
            ->assertSee('مذاکره‌ها', false)
            ->assertSee('ثبت مذاکره جدید', false)
            ->assertSeeLivewire('marketer.tables.negotiations-table');
    }

    public function test_orders_index_renders_powergrid_actions_context(): void
    {
        $this->actingAs($this->marketer)
            ->get(route('marketer.orders'))
            ->assertOk()
            ->assertSeeLivewire('marketer.tables.orders-table');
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
