<?php

namespace Tests\Feature\Marketer;

use Packages\Marketing\Models\MarketerProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Packages\Marketing\Services\MarketerRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::query()->create(['role_name' => 'بازاریاب', 'role_type' => 'marketer']);
        Role::query()->create(['role_name' => 'کاربر عادی', 'role_type' => 'user']);
        Role::query()->create(['role_name' => 'مدیر کل', 'role_type' => 'admin']);
    }

    public function test_successful_marketer_registration(): void
    {
        $service = app(MarketerRegistrationService::class);
        $service->sendOtp('09121234567');
        $service->verifyOtp('09121234567', '123456');

        $profile = $service->register('09121234567', '123456', [
            'name' => 'علی',
            'last_name' => 'بازاریاب',
            'national_id' => '0012345678',
            'city' => 'تهران',
            'address' => 'آدرس تست',
            'terms_accepted' => true,
        ]);

        $this->assertSame(MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING, $profile->status);
        $this->assertDatabaseHas('users', ['phone' => '09121234567']);
        $this->assertTrue($profile->user->isMarketer());
        $this->assertFalse($profile->user->isAdmin());
    }

    public function test_duplicate_mobile_registration_fails(): void
    {
        $service = app(MarketerRegistrationService::class);
        $service->sendOtp('09121234567');
        $service->verifyOtp('09121234567', '123456');
        $service->register('09121234567', '123456', [
            'name' => 'علی',
            'terms_accepted' => true,
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->sendOtp('09121234567');
    }

    public function test_pending_marketer_cannot_access_panel(): void
    {
        $user = User::factory()->create(['phone' => '09120000001']);
        UserRole::create([
            'user_id' => $user->id,
            'role_id' => Role::where('role_type', 'marketer')->first()->id,
        ]);
        MarketerProfile::create([
            'user_id' => $user->id,
            'status' => MarketerProfile::STATUS_PENDING,
            'terms_accepted' => true,
            'terms_accepted_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('marketer.dashboard'))
            ->assertRedirect(route('affiliate.pending'));
    }

    public function test_admin_can_approve_marketer_only_after_final_acceptance(): void
    {
        $admin = User::factory()->create();
        UserRole::create([
            'user_id' => $admin->id,
            'role_id' => Role::where('role_type', 'admin')->first()->id,
        ]);

        $marketer = User::factory()->create(['phone' => '09120000002']);
        $profile = MarketerProfile::create([
            'user_id' => $marketer->id,
            'status' => MarketerProfile::STATUS_MANAGER_APPROVAL_PENDING,
            'terms_accepted' => true,
            'terms_accepted_at' => now(),
            'general_contract_accepted_at' => now(),
            'final_contract_accepted_at' => now(),
        ]);

        $contract = \Packages\Marketing\Models\MarketerContract::query()->create([
            'marketer_user_id' => $marketer->id,
            'marketer_profile_id' => $profile->id,
            'type' => \Packages\Marketing\Models\MarketerContract::TYPE_FINAL,
            'contract_number' => 'F-TEST-1',
            'status' => \Packages\Marketing\Models\MarketerContract::STATUS_ACCEPTED,
            'body_html' => '<p>test</p>',
            'body_hash' => hash('sha256', '<p>test</p>'),
            'issued_at' => now(),
            'accepted_at' => now(),
        ]);
        \Packages\Marketing\Models\MarketerContractAcceptance::query()->create([
            'marketer_contract_id' => $contract->id,
            'marketer_user_id' => $marketer->id,
            'contract_type' => \Packages\Marketing\Models\MarketerContract::TYPE_FINAL,
            'contract_number' => $contract->contract_number,
            'body_hash' => $contract->body_hash,
            'body_html' => $contract->body_html,
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        app(MarketerRegistrationService::class)->approve($profile, $admin);

        $this->assertSame(MarketerProfile::STATUS_APPROVED, $profile->fresh()->status);
    }

    public function test_legacy_affiliate_register_redirects_to_start(): void
    {
        $this->get(route('affiliate.register'))
            ->assertRedirect(route('affiliate.start'));
    }

    public function test_guest_marketer_start_goes_to_site_register_with_affiliate_intended(): void
    {
        $this->get(route('affiliate.start'))
            ->assertRedirect(route('register'));

        $this->assertSame(route('affiliate', ['apply' => 1]), session('url.intended'));
    }

    public function test_guest_marketer_start_can_go_to_site_login(): void
    {
        $this->get(route('affiliate.start', ['to' => 'login']))
            ->assertRedirect(route('login'));

        $this->assertSame(route('affiliate', ['apply' => 1]), session('url.intended'));
    }

    public function test_authenticated_user_can_open_apply_via_start(): void
    {
        $user = User::factory()->create(['phone' => '09120000005']);
        UserRole::create([
            'user_id' => $user->id,
            'role_id' => Role::where('role_type', 'user')->first()->id,
        ]);

        $this->actingAs($user)
            ->get(route('affiliate.start'))
            ->assertRedirect(route('affiliate', ['apply' => 1]));
    }

    public function test_approved_marketer_start_goes_to_panel(): void
    {
        $user = User::factory()->create(['phone' => '09120000006']);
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

        $this->actingAs($user)
            ->get(route('affiliate.start'))
            ->assertRedirect(route('marketer.dashboard'));
    }

    public function test_approved_marketer_is_redirected_from_landing_to_panel(): void
    {
        $user = User::factory()->create(['phone' => '09120000004']);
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

        $this->actingAs($user)
            ->get(route('affiliate'))
            ->assertRedirect(route('marketer.dashboard'));
    }
}
