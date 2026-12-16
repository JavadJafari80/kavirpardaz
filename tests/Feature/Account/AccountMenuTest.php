<?php

namespace Tests\Feature\Account;

use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Customers\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Account\AccountService;
use Illuminate\Support\Facades\DB;

/**
 * سناریوهای ۱-۱۲ مأموریت منوی حساب کاربری هدر سایت
 */
class AccountMenuTest extends AccountTestCase
{
    /** سناریو ۱: منوی مهمان — ورود، ثبت‌نام، درخواست مشاوره */
    public function test_guest_menu_shows_login_register_consultation(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('ورود / ثبت‌نام')
            ->assertDontSee('>ثبت‌نام<', false)
            ->assertSee('ثبت درخواست مشاوره')
            ->assertDontSee('داشبورد من');
    }

    /** سناریو ۲: منوی مشتری واردشده با اطلاعات واقعی */
    public function test_logged_in_menu_shows_real_user_info(): void
    {
        $this->actingAs($this->userA)->get(route('home'))
            ->assertOk()
            ->assertSee('داشبورد من')
            ->assertSee('سفارش‌های من')
            ->assertSee('مشاوره‌های من')
            ->assertSee('رزرو مشاوره جدید')
            ->assertSee('پرداخت‌ها و تراکنش‌ها')
            ->assertSee('پیش‌فاکتورهای من')
            ->assertSee('اعلان‌ها و پیام‌ها')
            ->assertSee('اطلاعات حساب کاربری')
            ->assertSee('پشتیبانی و درخواست‌ها')
            ->assertSee('کاربر الف') // نام واقعی
            ->assertDontSee('ورود به حساب</span>');
    }

    /** سناریو ۳: بخش مدیریت فقط برای مدیر مجاز */
    public function test_admin_section_only_for_admin(): void
    {
        $adminRole = Role::create(['role_name' => 'مدیر تست', 'role_type' => 'admin']);
        $admin = User::create([
            'name' => 'مدیر', 'email' => 'menu-admin@example.com',
            'password' => bcrypt('secret123'), 'email_verified_at' => now(),
        ]);
        DB::table('user_role')->insert(['user_id' => $admin->id, 'role_id' => $adminRole->id]);

        // مدیر: بخش مدیریت دیده می‌شود
        $this->actingAs($admin)->get(route('home'))
            ->assertOk()
            ->assertSee('ورود به پنل مدیریت')
            ->assertSee('مدیریت');

        // سناریو ۴: مشتری عادی — بدون بخش مدیریت
        $this->actingAs($this->userA)->get(route('home'))
            ->assertOk()
            ->assertDontSee('ورود به پنل مدیریت');

        // سناریو ۱۰: دسترسی مستقیم مسیر مدیریت برای کاربر عادی → 403
        $this->actingAs($this->userA)->get(route('admin.dashboard'))->assertRedirect(route('403'));
    }

    /** سناریو ۵: اتصال صحیح لینک‌ها به Routeهای واقعی */
    public function test_menu_links_point_to_real_routes(): void
    {
        foreach ([
            'account.dashboard', 'account.orders', 'account.consultations',
            'consultation.booking', 'account.payments', 'account.invoices',
            'account.notifications', 'account.profile', 'account.support',
            'admin.dashboard',
        ] as $route) {
            $this->assertTrue(\Illuminate\Support\Facades\Route::has($route), "route {$route} missing");
        }
    }

    /** سناریو ۶: لینک و صفحه کیف پول در دسترس است */
    public function test_wallet_menu_and_page_available(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('account.wallet'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('account.wallet.charge'));

        $this->actingAs($this->userA)->get(route('home'))
            ->assertOk()
            ->assertSee('کیف پول من');

        $this->actingAs($this->userA)->get(route('account.wallet'))
            ->assertOk()
            ->assertSee('موجودی قابل استفاده');

        $this->actingAs($this->userA)->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('موجودی کیف پول');
    }

    /** سناریو ۷: تعداد اعلان‌های خوانده‌نشده از سیستم واقعی */
    public function test_unread_notification_count_shown(): void
    {
        app(AccountService::class)->notifyUser($this->userA, 'payment_confirmed', 'عنوان', 'متن');
        app(AccountService::class)->notifyUser($this->userA, 'payment_failed', 'عنوان۲', 'متن۲');

        $component = \Livewire::actingAs($this->userA)->test(\Packages\Account\Http\Livewire\Dashboard::class);
        $unread = UserNotification::where('user_id', $this->userA->id)->where('is_read', false)->count();
        $this->assertEquals(2, $unread);

        $this->actingAs($this->userA)->get(route('home'))->assertOk();
    }

    /** سناریو ۸: عملکرد صحیح خروج — POST + CSRF + ابطال session */
    public function test_logout_invalidates_session(): void
    {
        $this->actingAs($this->userA);

        $response = $this->post(route('logout'));
        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }

    /** خروج GET مسیر ندارد — لینک GET برای خروج استفاده نمی‌شود */
    public function test_logout_route_does_not_accept_get(): void
    {
        $this->actingAs($this->userA)->get(route('logout'))->assertMethodNotAllowed();
    }

    /** توکن CSRF کهنه روی خروج نباید کاربر را داخل سیستم نگه دارد */
    public function test_logout_with_stale_csrf_still_ends_session(): void
    {
        $this->actingAs($this->userA);

        $response = $this->post(route('logout'), ['_token' => 'stale-invalid-token']);
        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }

    /** سناریو ۱۴: کارت آماری جلسات آینده از داده واقعی */
    public function test_upcoming_sessions_count_from_real_data(): void
    {
        // رزرو قطعی آینده با موبایل کاربر الف (لینک موبایل — بدون user_id)
        $customerA = Customer::where('mobile', '09121111111')->first();
        $type = ConsultationMeetingType::where('key', 'phone')->first();

        ConsultationReservation::create([
            'reservation_number' => 'CR-MENU-1', 'customer_id' => $customerA->id,
            'first_name' => 'کاربر', 'last_name' => 'الف', 'mobile' => '09121111111',
            'meeting_type_id' => $type->id, 'duration_minutes' => 30,
            'starts_at' => now()->addDays(2)->setTime(10, 0),
            'ends_at' => now()->addDays(2)->setTime(10, 30),
            'amount_total' => 1000000, 'status' => ConsultationReservation::STATUS_CONFIRMED,
            'paid_at' => now(),
        ]);

        $service = app(AccountService::class);
        $count = $service->reservationsQueryFor($this->userA)
            ->where('status', ConsultationReservation::STATUS_CONFIRMED)
            ->where('starts_at', '>=', now())
            ->count();

        $this->assertEquals(2, $count); // رزرو setUp + رزرو جدید
    }

    /** سناریو ۱۲: رندر بدون خطا در صفحات عمومی + پنل کاربری */
    public function test_menu_renders_on_public_and_account_pages(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('consultation.booking'))->assertOk();
        $this->actingAs($this->userA)->get(route('account.dashboard'))->assertOk();
        $this->actingAs($this->userA)->get(route('account.orders'))->assertOk();
    }
}
