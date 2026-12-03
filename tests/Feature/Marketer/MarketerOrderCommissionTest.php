<?php

namespace Tests\Feature\Marketer;

use Packages\Customers\Models\Customer;
use Packages\Marketing\Models\MarketerCommission;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Catalog\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Models\WalletTransaction;
use Packages\Marketing\Services\CommissionRateService;
use Packages\Marketing\Services\CommissionService;
use Packages\Marketing\Services\MarketerCustomerService;
use Packages\Marketing\Services\MarketerOrderService;
use Packages\Marketing\Services\MarketerOrderWorkflowService;
use Packages\Marketing\Services\MarketerPayoutService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketerOrderCommissionTest extends TestCase
{
    use RefreshDatabase;

    private User $marketer;

    private User $admin;

    private Product $product;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Role::query()->create(['role_name' => 'بازاریاب', 'role_type' => 'marketer']);
        Role::query()->create(['role_name' => 'مدیر کل', 'role_type' => 'admin']);

        $this->marketer = $this->makeApprovedMarketer('09121110001');
        $this->admin = User::factory()->create();
        UserRole::create([
            'user_id' => $this->admin->id,
            'role_id' => Role::where('role_type', 'admin')->first()->id,
        ]);

        $this->product = Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سپیدار تست',
            'slug' => 'sepidar-marketer-test',
            'calculator_type' => Product::CALCULATOR_MODULE,
            'price_type' => Product::PRICE_FIXED,
            'is_active' => true,
            'publish_status' => Product::PUBLISH_PUBLISHED,
        ]);

        $this->customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'خریدار',
            'mobile' => '09129990001',
        ]);
    }

    public function test_draft_edit_submit_and_marketer_cannot_approve(): void
    {
        $orders = app(MarketerOrderService::class);
        $order = $orders->createDraftForCustomer($this->marketer, $this->customer, $this->product);

        $order->update([
            'selection_snapshot' => ['plan_slug' => 'x', 'calculation' => ['items' => [['name' => 'a']]]],
            'final_amount' => '1000000',
        ]);

        $order = $orders->submit($order->fresh(), $this->marketer);
        $this->assertSame(MarketerOrder::STATUS_SUBMITTED, $order->status);

        $this->expectException(ValidationException::class);
        $orders->assertEditable($order, $this->marketer);
    }

    public function test_marketer_cannot_approve_order(): void
    {
        $order = $this->submittedOrder('2000000');

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(MarketerOrderWorkflowService::class)->approve($order, $this->marketer, '2000000');
    }

    public function test_product_rate_and_specific_rate_priority(): void
    {
        $rates = app(CommissionRateService::class);
        $rates->setProductRate($this->product, '5.0000', $this->admin);
        $resolved = $rates->resolveEffectiveRate($this->marketer, $this->product);
        $this->assertSame('5.0000', $resolved['rate_percent']);
        $this->assertSame(MarketerCommission::RATE_SOURCE_PRODUCT, $resolved['source']);

        $rates->setMarketerRate($this->marketer, $this->product, '8.5000', $this->admin);
        $resolved = $rates->resolveEffectiveRate($this->marketer, $this->product);
        $this->assertSame('8.5000', $resolved['rate_percent']);
        $this->assertSame(MarketerCommission::RATE_SOURCE_MARKETER, $resolved['source']);
    }

    public function test_approve_credits_commission_once(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');

        $workflow = app(MarketerOrderWorkflowService::class);
        $approved = $workflow->approve($order, $this->admin, '1000000');

        $this->assertSame(MarketerOrder::STATUS_APPROVED, $approved->status);
        $this->assertDatabaseCount('marketer_commissions', 1);
        $this->assertSame('100000.00', (string) $approved->commission->commission_amount);
        $this->assertSame('100000.00', app(WalletService::class)->availableBalance($this->marketer));

        // Idempotent second credit attempt
        app(CommissionService::class)->creditForApprovedOrder($approved->fresh(), $this->admin);
        $this->assertDatabaseCount('marketer_commissions', 1);
        $this->assertSame(1, WalletTransaction::query()->where('type', WalletTransaction::TYPE_COMMISSION_CREDIT)->count());
    }

    public function test_inquiry_rahkaran_order_without_forced_commission_amount(): void
    {
        $rahkaran = Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'راهکاران ابری',
            'slug' => 'rahkaran-cloud',
            'calculator_type' => Product::CALCULATOR_INQUIRY,
            'price_type' => Product::PRICE_INQUIRY,
            'is_active' => true,
            'publish_status' => Product::PUBLISH_PUBLISHED,
        ]);

        $order = app(MarketerOrderService::class)->createDraftForCustomer($this->marketer, $this->customer, $rahkaran);
        $this->assertTrue($order->is_inquiry);

        $order = app(MarketerOrderService::class)->applyInquiryNotes($order, $this->marketer, 'نیاز به استقرار سازمانی و مشاوره تخصصی');
        $order = app(MarketerOrderService::class)->submit($order, $this->marketer);
        $this->assertSame(MarketerOrder::STATUS_SUBMITTED, $order->status);
        $this->assertSame('0.00', (string) $order->final_amount);
    }

    public function test_payout_reserve_reject_and_overdraw_guard(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');
        app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '1000000');

        $payouts = app(MarketerPayoutService::class);

        $this->expectException(ValidationException::class);
        $payouts->request($this->marketer, [
            'amount' => '200000',
            'iban' => 'IR120170000000123456789001',
            'account_holder' => 'علی بازاریاب',
        ]);
    }

    public function test_payout_flow_and_reject_release(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');
        app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '1000000');

        $payouts = app(MarketerPayoutService::class);
        $request = $payouts->request($this->marketer, [
            'amount' => '40000',
            'iban' => 'IR120170000000123456789001',
            'account_holder' => 'علی بازاریاب',
        ]);

        $this->assertSame('60000.00', app(WalletService::class)->availableBalance($this->marketer));

        $payouts->reject($request, $this->admin, 'اطلاعات بانکی نادرست');
        $this->assertSame('100000.00', app(WalletService::class)->availableBalance($this->marketer));
        $this->assertSame('rejected', $request->fresh()->status);
    }

    public function test_order_idor(): void
    {
        $other = $this->makeApprovedMarketer('09121110099');
        $order = $this->submittedOrder('500000');

        $this->actingAs($other)
            ->get(route('marketer.orders.show', $order))
            ->assertForbidden();
    }

    private function submittedOrder(string $amount): MarketerOrder
    {
        $orders = app(MarketerOrderService::class);
        $order = $orders->createDraftForCustomer($this->marketer, $this->customer, $this->product);
        $order->update([
            'selection_snapshot' => ['plan_slug' => 'demo', 'calculation' => ['items' => [['name' => 'x']]]],
            'final_amount' => $amount,
        ]);

        return $orders->submit($order->fresh(), $this->marketer);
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
            'terms_accepted' => true,
            'terms_accepted_at' => now(),
            'reviewed_at' => now(),
        ]);

        return $user;
    }
}
