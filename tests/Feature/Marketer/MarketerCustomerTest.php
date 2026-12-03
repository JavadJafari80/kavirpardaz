<?php

namespace Tests\Feature\Marketer;

use Packages\Customers\Models\Customer;
use Packages\Marketing\Models\CustomerOwnershipTransfer;
use Packages\Marketing\Models\MarketerProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Packages\Marketing\Services\MarketerActivityService;
use Packages\Marketing\Services\MarketerCustomerService;
use Packages\Marketing\Models\MarketerCustomerActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketerCustomerTest extends TestCase
{
    use RefreshDatabase;

    private User $marketer;

    private User $other;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Role::query()->create(['role_name' => 'بازاریاب', 'role_type' => 'marketer']);
        Role::query()->create(['role_name' => 'مدیر کل', 'role_type' => 'admin']);

        $this->marketer = $this->makeApprovedMarketer('09121111111');
        $this->other = $this->makeApprovedMarketer('09122222222');
        $this->admin = User::factory()->create();
        UserRole::create([
            'user_id' => $this->admin->id,
            'role_id' => Role::where('role_type', 'admin')->first()->id,
        ]);
    }

    public function test_create_customer(): void
    {
        $customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'رضا',
            'last_name' => 'مشتری',
            'mobile' => '09123334455',
            'purchase_probability' => 40,
            'estimated_amount' => '15000000',
            'negotiation_notes' => 'جلسه اول',
        ]);

        $this->assertSame($this->marketer->id, $customer->marketer_user_id);
        $this->assertSame('رضا مشتری', $customer->full_name);
    }

    public function test_duplicate_mobile_blocked_without_leaking_owner(): void
    {
        app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'اول',
            'mobile' => '09123334455',
        ]);

        try {
            app(MarketerCustomerService::class)->createForMarketer($this->other, [
                'first_name' => 'دوم',
                'mobile' => '09123334455',
            ]);
            $this->fail('Expected validation exception');
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->implode(' ');
            $this->assertStringContainsString('قبلاً', $message);
            $this->assertStringNotContainsString('رضا', $message);
            $this->assertStringNotContainsString('09121111111', $message);
        }
    }

    public function test_duplicate_national_id_and_company_ids(): void
    {
        app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'الف',
            'national_id' => '1234567890',
            'company_national_id' => '10101010101',
            'economic_code' => '411111111111',
        ]);

        $this->expectException(ValidationException::class);
        app(MarketerCustomerService::class)->createForMarketer($this->other, [
            'first_name' => 'ب',
            'national_id' => '1234567890',
        ]);
    }

    public function test_marketer_cannot_transfer_ownership(): void
    {
        $customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'مالک',
            'mobile' => '09125556677',
        ]);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(MarketerCustomerService::class)->transferOwnership($customer, $this->other, $this->marketer, 'تست');
    }

    public function test_admin_transfer_logs_audit(): void
    {
        $customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'مالک',
            'mobile' => '09125556677',
        ]);

        app(MarketerCustomerService::class)->transferOwnership($customer, $this->other, $this->admin, 'انتقال تست');

        $this->assertSame($this->other->id, $customer->fresh()->marketer_user_id);
        $this->assertDatabaseHas('customer_ownership_transfers', [
            'customer_id' => $customer->id,
            'from_marketer_user_id' => $this->marketer->id,
            'to_marketer_user_id' => $this->other->id,
            'changed_by' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'marketer.ownership_transfer',
        ]);
    }

    public function test_activity_history_and_idor(): void
    {
        $customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'فعالیت',
            'mobile' => '09126667788',
        ]);

        app(MarketerActivityService::class)->record($customer, $this->marketer, [
            'type' => MarketerCustomerActivity::TYPE_PHONE,
            'activity_date' => now()->toDateString(),
            'description' => 'تماس اولیه',
        ]);

        $this->assertDatabaseHas('marketer_customer_activities', [
            'customer_id' => $customer->id,
            'type' => MarketerCustomerActivity::TYPE_PHONE,
        ]);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(MarketerActivityService::class)->record($customer, $this->other, [
            'type' => MarketerCustomerActivity::TYPE_FOLLOW_UP,
            'description' => 'نباید ثبت شود',
        ]);
    }

    public function test_customer_show_idor(): void
    {
        $customer = app(MarketerCustomerService::class)->createForMarketer($this->marketer, [
            'first_name' => 'محرمانه',
            'mobile' => '09127778899',
        ]);

        $this->actingAs($this->other)
            ->get(route('marketer.customers.show', $customer))
            ->assertForbidden();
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
