<?php

namespace Tests\Feature\Sms;

use App\Jobs\SendSmsPatternJob;
use App\Livewire\Admin\Settings\SmsPatternManager;
use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\SmsLog;
use App\Models\SmsPattern;
use App\Models\User;
use App\Services\Sms\SmsPatternCatalog;
use App\Services\Sms\SmsPatternDispatcher;
use App\Services\Sms\SmsSettings;
use Database\Seeders\SmsSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class SmsPatternTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('sms.enabled', true);
        Config::set('sms.default', SmsSettings::PROVIDER_LOG);
        $this->seed(SmsSystemSeeder::class);
    }

    private function admin(): User
    {
        $role = Role::create(['role_name' => 'مدیر', 'role_type' => 'admin']);
        $section = AdminSection::create(['name' => 'سایت', 'icon' => 'fas fa-globe']);
        foreach ([
            ['پترن‌های پیامک', '/admin/settings/sms-patterns', 'fas fa-comment-sms'],
            ['تاریخچه پیامک', '/admin/settings/sms-logs', 'fas fa-clock-rotate-left'],
        ] as [$name, $link, $icon]) {
            $sub = AdminSubsection::create([
                'name' => $name,
                'link' => $link,
                'icon' => $icon,
                'section_id' => $section->id,
            ]);
            $sub->roles()->attach($role->id);
        }

        $user = User::factory()->create(['email_verified_at' => now()]);
        DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $role->id]);

        return $user->fresh();
    }

    public function test_seeder_creates_full_catalog_without_duplicates_on_rerun(): void
    {
        $count = SmsPattern::query()->count();
        $this->assertGreaterThanOrEqual(45, $count);

        $otp = SmsPattern::query()->where('event_key', 'auth.mobile_change')->first();
        $this->assertNotNull($otp);
        $this->assertTrue($otp->is_active);
        $this->assertSame(588018, $otp->smsir_template_id);
        $this->assertSame(SmsPattern::APPROVAL_APPROVED, $otp->approval_status);
        $this->assertContains('CODE', $otp->variableNames());
        $this->assertStringContainsString('#CODE#', (string) $otp->sample_text);

        $this->seed(SmsSystemSeeder::class);
        $this->assertSame($count, SmsPattern::query()->count());
    }

    public function test_panel_template_ids_are_real_and_unique(): void
    {
        $ids = SmsPattern::query()
            ->whereNotNull('smsir_template_id')
            ->pluck('smsir_template_id')
            ->all();

        $this->assertCount(40, $ids);
        $this->assertCount(40, array_unique($ids));
        $this->assertContains(272551, $ids); // phone quote
        $this->assertContains(483185, $ids); // login otp
    }

    public function test_pending_patterns_without_template_are_inactive(): void
    {
        foreach ([
            'customer.discount_code',
            'admin.new_software_order',
            'admin.new_hardware_order',
            'admin.new_consultation',
            'admin.new_support_ticket',
            'admin.new_payment',
        ] as $key) {
            $pattern = SmsPattern::query()->where('event_key', $key)->firstOrFail();
            $this->assertNull($pattern->smsir_template_id, $key);
            $this->assertSame(SmsPattern::APPROVAL_PENDING, $pattern->approval_status, $key);
            $this->assertFalse($pattern->is_active, $key);
        }
    }

    public function test_required_business_keys_exist(): void
    {
        foreach ([
            'auth.login_otp',
            'auth.register_otp',
            'auth.password_reset',
            'auth.mobile_change',
            'auth.mobile_verified',
            'software.order_registered',
            'software.payment_success',
            'software.license_expired',
            'hardware.order_shipped',
            'hardware.return_registered',
            'consultation.request_registered',
            'consultation.reminder',
            'support.ticket_registered',
            'support.ticket_reopened',
            'customer.welcome',
            'customer.discount_code',
            'admin.new_software_order',
            'admin.new_payment',
            'software.phone_quote_issued',
        ] as $key) {
            $this->assertTrue(
                SmsPattern::query()->where('event_key', $key)->exists(),
                "Missing pattern: {$key}"
            );
        }
    }

    public function test_shipped_pattern_variables_match_placeholders(): void
    {
        $pattern = SmsPattern::query()->where('event_key', 'hardware.order_shipped')->firstOrFail();
        $this->assertSame(['ORDER_NUMBER', 'TRACKING_CODE'], $pattern->variableNames());
        $this->assertSame(882301, $pattern->smsir_template_id);

        $body = app(SmsPatternDispatcher::class)->renderSample(
            (string) $pattern->sample_text,
            ['ORDER_NUMBER' => 'ST-9', 'TRACKING_CODE' => 'TRACK1']
        );
        $this->assertStringContainsString('ST-9', $body);
        $this->assertStringContainsString('TRACK1', $body);
    }

    public function test_dispatcher_skips_inactive_pattern(): void
    {
        SmsPattern::query()->where('event_key', 'auth.mobile_change')->update(['is_active' => false]);

        $result = app(SmsPatternDispatcher::class)->send('auth.mobile_change', '09121234567', ['CODE' => '123456']);
        $this->assertFalse($result->success);
        $this->assertStringContainsString('غیرفعال', (string) $result->message);
    }

    public function test_dispatcher_blocks_unapproved_pattern(): void
    {
        SmsPattern::query()->where('event_key', 'customer.discount_code')->update([
            'is_active' => true,
            'approval_status' => SmsPattern::APPROVAL_PENDING,
            'smsir_template_id' => null,
        ]);

        $result = app(SmsPatternDispatcher::class)->send(
            'customer.discount_code',
            '09121234567',
            ['DISCOUNT_CODE' => 'OFF10']
        );
        $this->assertFalse($result->success);
        $this->assertStringContainsString('تأیید نشده', (string) $result->message);

        $this->assertDatabaseHas('sms_logs', [
            'event_key' => 'customer.discount_code',
            'status' => SmsLog::STATUS_SKIPPED,
        ]);
    }

    public function test_dispatcher_rejects_missing_variables(): void
    {
        $result = app(SmsPatternDispatcher::class)->send('auth.mobile_change', '09121234567', []);
        $this->assertFalse($result->success);
    }

    public function test_dispatcher_sends_active_pattern_via_log_provider_without_real_sms(): void
    {
        $result = app(SmsPatternDispatcher::class)->send(
            'auth.mobile_change',
            '09121234567',
            ['CODE' => '654321']
        );
        $this->assertTrue($result->success, (string) $result->message);

        $this->assertDatabaseHas('sms_logs', [
            'event_key' => 'auth.mobile_change',
            'status' => SmsLog::STATUS_SENT,
            'smsir_template_id' => 588018,
        ]);

        $log = SmsLog::query()->where('event_key', 'auth.mobile_change')->latest('id')->first();
        $this->assertSame('***', $log->variables['CODE'] ?? null);
        $this->assertNotNull($log->sent_at);
        $this->assertNull($log->delivered_at);
    }

    public function test_dispatcher_renders_phone_quote_with_path_only_url_var(): void
    {
        $result = app(SmsPatternDispatcher::class)->send(
            'software.phone_quote_issued',
            '09120001111',
            [
                'NAME' => 'تست',
                'ORDER_NUMBER' => 'Q-1',
                'AMOUNT' => '1,000',
                'URL' => 'quote/view/abc',
            ]
        );
        $this->assertTrue($result->success, (string) $result->message);

        $pattern = SmsPattern::query()->where('event_key', 'software.phone_quote_issued')->firstOrFail();
        $this->assertSame(272551, $pattern->smsir_template_id);
        $this->assertSame(['NAME', 'ORDER_NUMBER', 'AMOUNT', 'URL'], $pattern->variableNames());
    }

    public function test_queue_job_dispatches_without_sending_when_sync_not_forced(): void
    {
        Queue::fake();

        SendSmsPatternJob::dispatch('auth.mobile_change', '09121234567', ['CODE' => '111111']);

        Queue::assertPushed(SendSmsPatternJob::class, function (SendSmsPatternJob $job) {
            return $job->eventKey === 'auth.mobile_change' && ($job->variables['CODE'] ?? null) === '111111';
        });
    }

    public function test_admin_can_create_and_toggle_pattern(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(SmsPatternManager::class)
            ->call('openCreate')
            ->set('title', 'پترن سفارشی')
            ->set('slug', 'custom-test-pattern')
            ->set('category', SmsPatternCatalog::CAT_CUSTOMER)
            ->set('event_key', 'customer.custom_test')
            ->set('sample_text', 'سلام #NAME#')
            ->set('variables', [['name' => 'NAME', 'label' => 'نام', 'example' => 'علی']])
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $id = SmsPattern::query()->where('slug', 'custom-test-pattern')->value('id');
        $this->assertNotNull($id);

        Livewire::actingAs($admin)
            ->test(SmsPatternManager::class)
            ->call('toggleActive', $id);

        $this->assertFalse((bool) SmsPattern::query()->find($id)->is_active);
    }

    public function test_system_pattern_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $otp = SmsPattern::query()->where('event_key', 'auth.mobile_change')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(SmsPatternManager::class)
            ->call('delete', $otp->id);

        $this->assertDatabaseHas('sms_patterns', ['id' => $otp->id]);
    }

    public function test_admin_settings_sms_patterns_route_requires_auth(): void
    {
        $this->get(route('admin.settings.sms-patterns'))->assertRedirect(route('login'));
        $this->actingAs($this->admin())->get(route('admin.settings.sms-patterns'))->assertOk();
    }

    public function test_admin_sms_logs_route_requires_auth(): void
    {
        $this->get(route('admin.settings.sms-logs'))->assertRedirect(route('login'));
        $this->actingAs($this->admin())->get(route('admin.settings.sms-logs'))->assertOk();
    }

    public function test_categories_cover_requested_modules(): void
    {
        foreach ([
            SmsPatternCatalog::CAT_AUTH,
            SmsPatternCatalog::CAT_SOFTWARE,
            SmsPatternCatalog::CAT_HARDWARE,
            SmsPatternCatalog::CAT_CONSULTATION,
            SmsPatternCatalog::CAT_SUPPORT,
            SmsPatternCatalog::CAT_CUSTOMER,
            SmsPatternCatalog::CAT_ADMIN,
        ] as $cat) {
            $this->assertTrue(SmsPattern::query()->where('category', $cat)->exists(), $cat);
        }
    }

    public function test_seeder_resyncs_panel_template_id_authoritatively(): void
    {
        $pattern = SmsPattern::query()->where('event_key', 'auth.mobile_change')->firstOrFail();
        $pattern->update([
            'smsir_template_id' => 999001,
            'approval_status' => SmsPattern::APPROVAL_APPROVED,
            'is_active' => true,
        ]);

        $this->seed(SmsSystemSeeder::class);

        $fresh = $pattern->fresh();
        $this->assertSame(588018, $fresh->smsir_template_id);
        $this->assertSame(SmsPattern::APPROVAL_APPROVED, $fresh->approval_status);
        $this->assertTrue($fresh->is_active);
    }

    public function test_no_api_key_in_seed_data_files(): void
    {
        $paths = [
            database_path('data/smsir_panel_templates.php'),
            database_path('seeders/SmsSystemSeeder.php'),
            app_path('Services/Sms/SmsPatternCatalog.php'),
        ];

        foreach ($paths as $path) {
            $contents = file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression('/SMSIR_API_KEY\s*=\s*[^\s]+/', $contents);
            $this->assertStringNotContainsString('x-api-key', strtolower($contents));
            $this->assertDoesNotMatchRegularExpression('/api[_-]?key[\'\"]?\s*=>\s*[\'\"][A-Za-z0-9]{10,}/i', $contents);
        }
    }
}
