<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\PhoneLogin;
use App\Livewire\Auth\PhoneRegister;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\AuthOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('ورود')
            ->assertSee('شماره موبایل')
            ->assertDontSee('گوگل')
            ->assertDontSee('رمز عبور');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('ثبت‌نام')
            ->assertSee('شماره موبایل')
            ->assertDontSee('گوگل');
    }

    public function test_login_otp_flow_authenticates_existing_user(): void
    {
        $user = User::factory()->create(['phone' => '09123334455']);

        Livewire::test(PhoneLogin::class)
            ->set('phone', '09123334455')
            ->call('sendCode')
            ->assertSet('step', 'otp')
            ->set('otp', '123456')
            ->call('verify')
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_unknown_phone(): void
    {
        Livewire::test(PhoneLogin::class)
            ->set('phone', '09120000000')
            ->call('sendCode')
            ->assertHasErrors(['phone']);
    }

    public function test_register_otp_flow_creates_user(): void
    {
        Livewire::test(PhoneRegister::class)
            ->set('phone', '09125556677')
            ->call('sendCode')
            ->assertSet('step', 'otp')
            ->set('otp', '123456')
            ->call('verifyOtp')
            ->assertSet('step', 'profile')
            ->set('name', 'سارا')
            ->set('last_name', 'محمدی')
            ->call('complete')
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'phone' => '09125556677',
            'name' => 'سارا',
            'last_name' => 'محمدی',
        ]);
    }

    public function test_register_rejects_existing_phone(): void
    {
        User::factory()->create(['phone' => '09121112233']);

        Livewire::test(PhoneRegister::class)
            ->set('phone', '09121112233')
            ->call('sendCode')
            ->assertHasErrors(['phone']);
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
            ->assertSee('حالت توسعه لوکال');
    }
}
