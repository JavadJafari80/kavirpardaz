<?php

namespace Tests\Feature\Consultation;

use Packages\Consultation\Models\ConsultationPricingRule;
use Illuminate\Support\Facades\DB;
use Packages\Consultation\Models\ConsultationReservation;
use App\Models\Role;
use App\Models\User;
use Packages\Consultation\Services\NotificationService;

/**
 * سناریوهای ۱۷، ۱۸ مأموریت — مجوزهای پنل و غیرفعال‌بودن SMS بدون خطا
 */
class ConsultationNotificationsTest extends ConsultationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->clearPricingRules();
        ConsultationPricingRule::create(['title' => 'پایه', 'rule_type' => 'duration', 'match_duration_id' => $this->seedBase()['d30']->id, 'amount' => 1000000, 'is_active' => true]);
    }

    private function makeReservation(): ConsultationReservation
    {
        $data = $this->seedBase();

        return app(\Packages\Consultation\Services\ConsultationReservationService::class)->createFromBooking([
            'first_name' => 'نگار', 'last_name' => 'محمدی', 'mobile' => '09125550000',
            'topic_ids' => [$data['topicA']->id],
            'meeting_type_key' => 'phone',
            'duration_minutes' => 30,
            'starts_at' => $data['saturday']->format('Y-m-d H:i:s'),
        ]);
    }

    /** سناریو ۱۸: SMS غیرفعال → بدون خطا، لاگ skipped، بدون درخواست خارجی */
    public function test_sms_disabled_never_fails(): void
    {
        \Packages\Settings\Helpers\SettingsHelper::set('consultation_sms_enabled', false, 'boolean');
        $reservation = $this->makeReservation();

        // notify هرگز Exception نمی‌دهد
        app(NotificationService::class)->notify($reservation, 'reservation_created');

        $logs = $reservation->notificationLogs()->where('channel', 'sms')->get();
        $this->assertTrue($logs->where('status', 'skipped')->count() >= 1);
        $this->assertNull($logs->firstWhere('status', 'sent'));
    }

    /** کانال دیتابیس: اعلان واقعی برای مدیران در user_notifications */
    public function test_database_channel_notifies_admins(): void
    {
        $adminRole = Role::create(['role_name' => 'مدیر آزمایشی', 'role_type' => 'admin']);
        $admin = User::create(['name' => 'ادمین مشاوره', 'email' => 'cons-admin@example.com', 'password' => bcrypt('secret123')]);
        DB::table('user_role')->insert(['user_id' => $admin->id, 'role_id' => $adminRole->id]);

        $reservation = $this->makeReservation();
        app(NotificationService::class)->notify($reservation, 'reservation_created');

        $notification = \App\Models\UserNotification::where('user_id', $admin->id)
            ->where('type', 'reservation_created')->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString($reservation->reservation_number, $notification->message ?? '');

        $log = $reservation->notificationLogs()->where('channel', 'database')->first();
        $this->assertEquals('sent', $log->status);
    }

    /** رخداد ناشناخته هم سیستم را نمی‌شکند */
    public function test_unknown_event_does_not_throw(): void
    {
        $reservation = $this->makeReservation();
        app(NotificationService::class)->notify($reservation, 'unknown_event_xyz');
        $this->assertTrue(true);
    }

    /** سناریو ۱۷: مجوزها — رزرو موفق لاگین مدیر؛ کاربر بدون دسترسی رد می‌شود */
    public function test_admin_can_access_consultation_pages(): void
    {
        $this->seed(\Database\Seeders\AdminSectionsSeeder::class);
        $adminRole = Role::create(['role_name' => 'مدیر کل تست', 'role_type' => 'admin']);
        $admin = User::create([
            'name' => 'مدیر کل', 'email' => 'root-admin@example.com',
            'password' => bcrypt('secret123'), 'email_verified_at' => now(),
        ]);
        DB::table('user_role')->insert(['user_id' => $admin->id, 'role_id' => $adminRole->id]);

        // دسترسی به همه زیربخش‌های مشاوره (مطابق RoleAccessSeeder: نقش مدیر کل = همه)
        foreach (\App\Models\AdminSubsection::where('link', 'like', '%consultation%')->get() as $subsection) {
            \App\Models\RoleAccess::firstOrCreate(['role_id' => $adminRole->id, 'subsection_id' => $subsection->id]);
        }

        $this->actingAs($admin)->get(route('consultation.admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('consultation.admin.reservations'))->assertOk();
        $this->actingAs($admin)->get(route('consultation.admin.pricing'))->assertOk();
        $this->actingAs($admin)->get(route('consultation.admin.calendar'))->assertOk();
    }

    /** کاربر بدون دسترسی به مشاوره → 403 */
    public function test_user_without_access_gets_403(): void
    {
        $this->seed(\Database\Seeders\AdminSectionsSeeder::class);
        $role = Role::create(['role_name' => 'پشتیبان تست', 'role_type' => 'support']);
        $user = User::create([
            'name' => 'پشتیبان', 'email' => 'support-c@example.com',
            'password' => bcrypt('secret123'), 'email_verified_at' => now(),
        ]);
        DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $role->id]);

        // فقط داشبورد عمومی پنل را می‌بیند
        foreach (\App\Models\AdminSubsection::where('link', '/admin/dashboard')->get() as $subsection) {
            \App\Models\RoleAccess::firstOrCreate(['role_id' => $role->id, 'subsection_id' => $subsection->id]);
        }

        $this->actingAs($user)->get(route('consultation.admin.pricing'))->assertRedirect(route('403'));
    }
}
