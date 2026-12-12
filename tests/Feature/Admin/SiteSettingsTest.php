<?php

namespace Tests\Feature\Admin;

use Packages\Settings\Helpers\SettingsHelper;
use App\Livewire\Admin\Settings\SiteSettings;
use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use Packages\Settings\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_renders_for_authenticated_admin(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        $this->actingAs($user)
            ->get('/admin/settings')
            ->assertOk()
            ->assertSeeLivewire(SiteSettings::class);
    }

    public function test_save_settings_persists_values(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        $component = Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->set('site_title', 'عنوان تست')
            ->set('allow_registration', false)
            ->set('mail_mailer', 'log')
            ->call('saveSettings');

        $component->assertHasNoErrors();

        $this->assertSame('عنوان تست', SettingsHelper::get('site_title'));
        $this->assertFalse(SettingsHelper::get('allow_registration'));
        $this->assertSame('log', SettingsHelper::get('mail_mailer'));
    }

    public function test_save_does_not_wipe_existing_mail_password_when_left_blank(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        Setting::create([
            'key' => 'mail_password',
            'value' => 'secret-pass',
            'type' => 'string',
        ]);

        Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->set('site_title', 'عنوان')
            ->set('mail_password', '')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame('secret-pass', SettingsHelper::get('mail_password'));
    }

    public function test_validation_rejects_empty_site_title(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->set('site_title', '')
            ->call('saveSettings')
            ->assertHasErrors(['site_title' => 'required']);
    }

    public function test_sms_settings_persist(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->set('site_title', 'عنوان')
            ->set('sms_enabled', true)
            ->set('sms_provider', 'smsir')
            ->set('sms_smsir_api_key', 'sms-key-test')
            ->set('sms_smsir_line_number', '30001234567890')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertTrue((bool) SettingsHelper::get('sms_enabled'));
        $this->assertSame('smsir', SettingsHelper::get('sms_provider'));
        $this->assertSame('sms-key-test', SettingsHelper::get('sms_smsir_api_key'));
        $this->assertSame('30001234567890', SettingsHelper::get('sms_smsir_line_number'));
        $this->assertTrue(config('sms.enabled'));
        $this->assertSame('sms-key-test', config('sms.smsir.api_key'));
    }

    public function test_payment_gateway_settings_persist(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->set('site_title', 'عنوان')
            ->set('payment_gateway_zarinpal_enabled', true)
            ->set('payment_gateway_sandbox_enabled', true)
            ->set('payment_active_gateway', 'zarinpal')
            ->set('payment_zarinpal_merchant_id', '11111111-1111-1111-1111-111111111111')
            ->set('payment_zarinpal_sandbox', true)
            ->set('payment_zarinpal_currency', 'IRR')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame('zarinpal', SettingsHelper::get('payment_active_gateway'));
        $this->assertTrue((bool) SettingsHelper::get('payment_gateway_zarinpal_enabled'));
        $this->assertSame('11111111-1111-1111-1111-111111111111', SettingsHelper::get('payment_zarinpal_merchant_id'));
        $this->assertSame('zarinpal', config('payment.default_gateway'));
        $this->assertSame('11111111-1111-1111-1111-111111111111', config('payment.zarinpal.merchant_id'));
    }

    public function test_favicon_ico_upload_is_accepted(): void
    {
        Storage::fake('public');

        $user = $this->makeAdminWithSettingsAccess();

        $favicon = UploadedFile::fake()->create('favicon.ico', 10, 'image/x-icon');

        Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->set('site_title', 'عنوان')
            ->set('favicon', $favicon)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $storedPath = SettingsHelper::get('favicon');
        $this->assertNotNull($storedPath);
        Storage::disk('public')->assertExists($storedPath);
    }

    public function test_core_tools_can_clear_cache_and_report_storage_status(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        $component = Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->call('changeTab', 'tools')
            ->assertSet('activeTab', 'tools')
            ->call('refreshStorageLinkStatus')
            ->assertNotSet('storageLinkStatus', null)
            ->call('clearCache');

        $this->assertNotSame('', $component->get('toolsOutput'));
    }

    public function test_tools_tab_reports_npm_build_status(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->call('changeTab', 'tools')
            ->assertSee('npm run build')
            ->call('refreshNpmBuildStatus')
            ->assertNotSet('npmBuildStatus', null);
    }

    public function test_ensure_storage_link_tool_runs(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->call('ensureStorageLink')
            ->assertNotSet('storageLinkStatus', null)
            ->assertNotSet('toolsOutput', '');
    }

    public function test_unauthorized_seeder_class_is_rejected(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        $component = Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->set('selectedSeeder', 'Database\\Seeders\\NotAllowedSeeder')
            ->call('runSelectedSeeder');

        $this->assertSame('کلاس سیدر مجاز نیست.', $component->get('toolsOutput'));
    }

    public function test_migrate_fresh_tool_is_callable(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        $component = Livewire::actingAs($user)
            ->test(SiteSettings::class)
            ->call('runMigrateFresh');

        $this->assertNotSame('', $component->get('toolsOutput'));
    }

    private function makeAdminWithSettingsAccess(): User
    {
        $role = Role::create([
            'role_name' => 'مدیر',
            'role_type' => 'admin',
        ]);

        $section = AdminSection::create([
            'name' => 'سیستم',
            'icon' => 'fas fa-cog',
        ]);

        $subsection = AdminSubsection::create([
            'name' => 'تنظیمات',
            'link' => '/admin/settings',
            'icon' => 'fas fa-cog',
            'section_id' => $section->id,
        ]);

        $subsection->roles()->attach($role->id);

        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }
}
