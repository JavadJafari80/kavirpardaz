<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\PhoneLogin;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\AuthOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class PhoneAuthOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['role_name' => 'کاربر', 'role_type' => 'user']);
    }

    public function test_login_and_register_pages_render_minimal_sms_ui(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('ورود / ثبت‌نام')
            ->assertSee('شماره موبایل')
            ->assertDontSee('گوگل')
            ->assertDontSee('رمز عبور')
            ->assertDontSee('حساب کاربری ندارید؟');

        $this->get(route('register'))
            ->assertRedirect(route('login'));
    }

    public function test_login_otp_flow_authenticates_existing_user(): void
    {
        $user = User::factory()->create(['phone' => '09123334455']);

        Livewire::test(PhoneLogin::class)
            ->set('phone', '09123334455')
            ->call('sendCode')
            ->assertSet('step', 'otp')
            ->assertSet('needsProfile', false)
            ->assertDontSee('نام خانوادگی')
            ->set('otp', '123456')
            ->call('verify')
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_unknown_phone_is_created_and_signed_in_after_otp(): void
    {
        Livewire::test(PhoneLogin::class)
            ->set('phone', '09125556677')
            ->call('sendCode')
            ->assertSet('step', 'otp')
            ->assertSet('needsProfile', true)
            ->assertSee('نام خانوادگی')
            ->set('otp', '123456')
            ->call('verify')
            ->assertHasErrors(['name', 'lastName']);

        $this->assertGuest();

        Livewire::test(PhoneLogin::class)
            ->set('phone', '09125556677')
            ->call('sendCode')
            ->set('name', 'سارا')
            ->set('lastName', 'محمدی')
            ->set('otp', '123456')
            ->call('verify')
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();
        $user = User::query()->where('phone', '09125556677')->first();
        $this->assertNotNull($user);
        $this->assertSame('سارا', $user->name);
        $this->assertSame('محمدی', $user->last_name);
        $this->assertTrue($user->roles()->where('role_type', 'user')->exists());
    }

    public function test_existing_user_keeps_profile_when_signing_in(): void
    {
        $user = User::factory()->create([
            'phone' => '09121112233',
            'name' => 'سارا',
            'last_name' => 'محمدی',
        ]);
        $role = Role::query()->where('role_type', 'user')->first();
        $user->roles()->attach($role->id);

        Livewire::test(PhoneLogin::class)
            ->set('phone', '09121112233')
            ->call('sendCode')
            ->set('otp', '123456')
            ->call('verify')
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertSame('سارا', $user->name);
        $this->assertSame('محمدی', $user->last_name);
        $this->assertSame(1, User::query()->where('phone', '09121112233')->count());
        $this->assertSame(1, $user->roles()->count());
    }

    public function test_new_account_is_blocked_when_registration_is_disabled(): void
    {
        \Packages\Settings\Helpers\SettingsHelper::set('allow_registration', false, 'boolean');

        Livewire::test(PhoneLogin::class)
            ->set('phone', '09120000000')
            ->call('sendCode')
            ->assertHasErrors(['phone']);

        $this->assertDatabaseMissing('users', ['phone' => '09120000000']);
    }

    public function test_wrong_otp_is_rejected(): void
    {
        User::factory()->create(['phone' => '09124445566']);

        Livewire::test(PhoneLogin::class)
            ->set('phone', '09124445566')
            ->call('sendCode')
            ->set('otp', '000000')
            ->call('verify')
            ->assertHasErrors(['otp']);

        $this->assertGuest();
    }

    public function test_auth_otp_service_normalizes_phone(): void
    {
        $svc = app(AuthOtpService::class);
        $this->assertSame('09121234567', $svc->normalize('9121234567'));
        $this->assertSame('09121234567', $svc->normalize('+98 912 123 4567'));
        $this->assertNull($svc->normalize('12345'));
    }

    public function test_login_shows_local_dev_otp_hint(): void
    {
        User::factory()->create(['phone' => '09126667788']);

        Livewire::test(PhoneLogin::class)
            ->set('phone', '09126667788')
            ->call('sendCode')
            ->assertSet('step', 'otp')
            ->assertSet('devOtpHint', '123456')
            ->assertSee('حالت توسعه لوکال')
            ->assertDontSee('wire:poll', false);
    }

    public function test_resend_waits_for_the_cooldown_without_polling(): void
    {
        Livewire::test(PhoneLogin::class)
            ->set('phone', '09127778899')
            ->call('sendCode')
            ->call('resend')
            ->assertSet('step', 'otp');

        $this->assertSame(1, (int) Cache::get('auth_otp_send:access:09127778899'));

        Livewire::test(PhoneLogin::class)
            ->set('phone', '09127778899')
            ->set('step', 'otp')
            ->set('resendAvailableAt', time() - 1)
            ->call('resend');

        $this->assertSame(2, (int) Cache::get('auth_otp_send:access:09127778899'));
    }
}
