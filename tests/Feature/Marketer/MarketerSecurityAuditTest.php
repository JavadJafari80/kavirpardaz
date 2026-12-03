<?php

namespace Tests\Feature\Marketer;

use Packages\Customers\Models\Customer;
use Packages\Marketing\Models\MarketerCommission;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerPayoutRequest;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Catalog\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Models\WalletTransaction;
use App\Services\ActivityLogger;
use Packages\Marketing\Services\CommissionRateService;
use Packages\Marketing\Services\CommissionService;
use Packages\Marketing\Services\MarketerCustomerService;
use Packages\Marketing\Services\MarketerOrderService;
use Packages\Marketing\Services\MarketerOrderWorkflowService;
use Packages\Marketing\Services\MarketerPayoutService;
use App\Services\Security\SensitiveIdentity;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketerSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $marketer;

    private User $other;

    private User $admin;

    private Product $product;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Role::query()->create(['role_name' => 'بازاریاب', 'role_type' => 'marketer']);
        Role::query()->create(['role_name' => 'مدیر کل', 'role_type' => 'admin']);
        Role::query()->create(['role_name' => 'کاربر عادی', 'role_type' => 'user']);

        $this->marketer = $this->makeApprovedMarketer('09121110001');
        $this->other = $this->makeApprovedMarketer('09121110002');
        $this->admin = User::factory()->create();
        UserRole::create([
            'user_id' => $this->admin->id,
            'role_id' => Role::where('role_type', 'admin')->first()->id,
        ]);

        $this->product = Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سپیدار ممیزی',
            'slug' => 'sepidar-audit-test',
            'calculator_type' => Product::CALCULATOR_MODULE,
            'price_type' => Product::PRICE_FIXED,
            'is_active' => true,
            'publish_status' => Product::PUBLISH_PUBLISHED,
        ]);

        $this->customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'ممیزی',
            'mobile' => '09129990011',
            'national_id' => '0011223344',
        ]);
    }

    public function test_approve_without_rate_rolls_back_order_and_wallet(): void
    {
        $order = $this->submittedOrder('1000000');

        try {
            app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '1000000');
            $this->fail('Expected validation for missing rate');
        } catch (ValidationException $e) {
            $this->assertSame(MarketerOrder::STATUS_SUBMITTED, $order->fresh()->status);
            $this->assertDatabaseCount('marketer_commissions', 0);
            $this->assertSame('0.00', app(WalletService::class)->availableBalance($this->marketer));
        }
    }

    public function test_double_approve_does_not_double_credit(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');
        $workflow = app(MarketerOrderWorkflowService::class);

        $workflow->approve($order, $this->admin, '1000000');
        $this->expectException(ValidationException::class);
        $workflow->approve($order->fresh(), $this->admin, '1000000');
    }

    public function test_rate_change_after_approval_does_not_change_snapshot(): void
    {
        $rates = app(CommissionRateService::class);
        $rates->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');
        $approved = app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '1000000');

        $rates->setProductRate($this->product, '50.0000', $this->admin);

        $commission = $approved->commission()->first();
        $this->assertSame('10.0000', (string) $commission->rate_percent);
        $this->assertSame('100000.00', (string) $commission->commission_amount);
        $this->assertSame('10.0000', $commission->snapshot['rate_percent']);
    }

    public function test_commission_uses_admin_approved_amount_not_draft_amount(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('5000000');
        $approved = app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '2000000');

        $this->assertSame('200000.00', (string) $approved->commission->commission_amount);
        $this->assertSame('2000000.00', (string) $approved->approved_amount);
    }

    public function test_commission_reversal_records_debt_when_already_withdrawn(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');
        $approved = app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '1000000');

        app(MarketerPayoutService::class)->request($this->marketer, [
            'amount' => '100000',
            'iban' => 'IR120170000000123456789001',
            'account_holder' => 'علی',
        ]);
        $this->assertSame('0.00', app(WalletService::class)->availableBalance($this->marketer));

        app(CommissionService::class)->reverse($approved->commission, $this->admin, 'فروش اشتباه');

        $this->assertSame(MarketerCommission::STATUS_REVERSED, $approved->commission->fresh()->status);
        $this->assertSame('0.00', app(WalletService::class)->availableBalance($this->marketer));
        $this->assertSame('100000.00', (string) $this->marketer->marketerProfile->fresh()->commission_debt);
    }

    public function test_concurrent_payout_requests_cannot_overdraw(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');
        app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '1000000');

        $payouts = app(MarketerPayoutService::class);
        $ok = 0;
        $fail = 0;

        // Simulate sequential locked race: second must fail after first reserves.
        try {
            $payouts->request($this->marketer, [
                'amount' => '70000',
                'iban' => 'IR120170000000123456789001',
                'account_holder' => 'علی',
            ]);
            $ok++;
        } catch (ValidationException) {
            $fail++;
        }

        try {
            $payouts->request($this->marketer, [
                'amount' => '70000',
                'iban' => 'IR120170000000123456789001',
                'account_holder' => 'علی',
            ]);
            $ok++;
        } catch (ValidationException) {
            $fail++;
        }

        $this->assertSame(1, $ok);
        $this->assertSame(1, $fail);
        $this->assertSame('30000.00', app(WalletService::class)->availableBalance($this->marketer));
        $this->assertSame(1, MarketerPayoutRequest::query()->count());
    }

    public function test_paid_payout_cannot_be_rejected_or_cancelled(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');
        app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '1000000');

        $payouts = app(MarketerPayoutService::class);
        $request = $payouts->request($this->marketer, [
            'amount' => '40000',
            'iban' => 'IR120170000000123456789001',
            'account_holder' => 'علی',
        ]);
        $payouts->markPaid($request, $this->admin, 'TRACK-1');

        $this->expectException(ValidationException::class);
        $payouts->reject($request->fresh(), $this->admin, 'نباید رد شود');
    }

    public function test_double_pay_is_idempotent_and_cancel_paid_fails(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');
        app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '1000000');

        $payouts = app(MarketerPayoutService::class);
        $request = $payouts->request($this->marketer, [
            'amount' => '25000',
            'iban' => 'IR120170000000123456789001',
            'account_holder' => 'علی',
        ]);
        $first = $payouts->markPaid($request, $this->admin, 'TRACK-A');
        $second = $payouts->markPaid($request->fresh(), $this->admin, 'TRACK-B');

        $this->assertSame('TRACK-A', $first->payment_tracking_code);
        $this->assertSame('TRACK-A', $second->payment_tracking_code);

        $this->expectException(ValidationException::class);
        $payouts->cancel($request->fresh(), $this->admin, 'لغو بعد از پرداخت');
    }

    public function test_cancel_payout_releases_funds_once(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');
        app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '1000000');

        $payouts = app(MarketerPayoutService::class);
        $request = $payouts->request($this->marketer, [
            'amount' => '40000',
            'iban' => 'IR120170000000123456789001',
            'account_holder' => 'علی',
        ]);

        $payouts->cancel($request, $this->marketer, 'انصراف');
        $this->assertSame('100000.00', app(WalletService::class)->availableBalance($this->marketer));

        $again = $payouts->cancel($request->fresh(), $this->marketer, 'تکرار');
        $this->assertSame(MarketerPayoutRequest::STATUS_CANCELLED, $again->status);
        $this->assertSame(1, WalletTransaction::query()->where('type', WalletTransaction::TYPE_PAYOUT_RELEASE)->count());
        $this->assertSame('100000.00', app(WalletService::class)->availableBalance($this->marketer));
    }

    public function test_ownership_transfer_keeps_old_order_commission_owner(): void
    {
        app(CommissionRateService::class)->setProductRate($this->product, '10.0000', $this->admin);
        $order = $this->submittedOrder('1000000');
        $approved = app(MarketerOrderWorkflowService::class)->approve($order, $this->admin, '1000000');

        app(MarketerCustomerService::class)->transferOwnership($this->customer, $this->other, $this->admin, 'انتقال تست ممیزی');

        $this->assertSame($this->other->id, $this->customer->fresh()->marketer_user_id);
        $this->assertSame($this->marketer->id, $approved->fresh()->marketer_user_id);
        $this->assertSame($this->marketer->id, $approved->commission->fresh()->marketer_user_id);
        $this->assertSame('100000.00', app(WalletService::class)->availableBalance($this->marketer));
        $this->assertSame('0.00', app(WalletService::class)->availableBalance($this->other));
    }

    public function test_marketer_cannot_access_admin_or_change_rates(): void
    {
        $this->actingAs($this->marketer)
            ->get('/admin/marketer/dashboard')
            ->assertRedirect();

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(CommissionRateService::class)->setProductRate($this->product, '99.0000', $this->marketer);
    }

    public function test_identity_hash_written_and_logs_scrubbed(): void
    {
        $this->assertNotNull($this->customer->national_id_hash);
        $this->assertSame(SensitiveIdentity::hash('0011223344'), $this->customer->national_id_hash);
        $this->assertSame('001****344', $this->customer->maskedNationalId());

        ActivityLogger::log('test.sensitive', 'تست', 'marketer', $this->customer, [
            'national_id' => '0011223344',
            'iban' => 'IR120170000000123456789001',
            'safe' => 'ok',
        ]);

        $this->assertDatabaseHas('activity_logs', ['action' => 'test.sensitive']);
        $log = DB::table('activity_logs')->where('action', 'test.sensitive')->first();
        $props = json_decode($log->properties, true);
        $this->assertSame('[redacted]', $props['national_id']);
        $this->assertSame('[redacted]', $props['iban']);
        $this->assertSame('ok', $props['safe']);
    }

    public function test_poisoned_client_calculation_is_ignored_when_no_valid_plan(): void
    {
        $orders = app(MarketerOrderService::class);
        $order = $orders->createDraftForCustomer($this->marketer, $this->customer, $this->product);

        $this->expectException(ValidationException::class);
        $orders->applyCalculatorSelection($order, $this->marketer, [
            'plan_slug' => 'non-existent-plan-slug',
            'module_ids' => [1],
            'option_quantities' => [],
            'calculation' => ['total' => 999999999, 'items' => [['name' => 'hack']]],
            'final_amount' => '999999999',
        ]);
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
