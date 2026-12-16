<?php

namespace Tests\Feature\Account;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccountSidebarTest extends AccountTestCase
{
    public function test_account_sidebar_shows_grouped_navigation(): void
    {
        $this->actingAs($this->userA)
            ->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('سفارش و خرید')
            ->assertSee('مشاوره')
            ->assertSee('مالی')
            ->assertSee('حساب و پشتیبانی')
            ->assertSee('دسترسی سریع')
            ->assertSee('داشبورد')
            ->assertSee('سفارش‌های من')
            ->assertSee('سفارش‌های فروشگاه')
            ->assertSee('علاقه‌مندی فروشگاه')
            ->assertSee('جلسات مشاوره من')
            ->assertSee('رزرو جلسه مشاوره')
            ->assertSee('پرداخت‌ها و تراکنش‌ها')
            ->assertSee('کیف پول من')
            ->assertSee('پیش‌فاکتورها')
            ->assertSee('اعلان‌ها')
            ->assertSee('اطلاعات حساب')
            ->assertSee('پشتیبانی و درخواست‌ها')
            ->assertDontSee('فروشگاه سخت‌افزار')
            ->assertDontSee('سخت‌افزار')
            ->assertSee('مشاهده نرم‌افزارها')
            ->assertSee('خروج از حساب')
            ->assertDontSee('ورود به پنل مدیریت');
    }

    public function test_active_finance_group_is_marked_open_on_wallet_page(): void
    {
        $html = $this->actingAs($this->userA)
            ->get(route('account.wallet'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-group="finance"', $html);
        $this->assertStringContainsString('acc-nav__group is-current', $html);
        $this->assertTrue(
            str_contains($html, '"finance":true') || str_contains($html, '\u0022finance\u0022:true'),
            'Expected finance group to be initially open'
        );
        $this->assertStringContainsString('aria-current="page"', $html);
    }

    public function test_admin_group_visible_only_for_admin_role(): void
    {
        $role = Role::create(['role_name' => 'مدیر سایدبار', 'role_type' => 'admin']);
        $admin = User::create([
            'name' => 'مدیر سایدبار',
            'email' => 'sidebar-admin@example.com',
            'password' => bcrypt('secret123'),
            'email_verified_at' => now(),
        ]);
        DB::table('user_role')->insert(['user_id' => $admin->id, 'role_id' => $role->id]);

        $this->actingAs($admin)
            ->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('ورود به پنل مدیریت')
            ->assertSee('مدیریت');
    }
}
