<?php

namespace Tests\Feature\Admin;

use App\Helpers\SettingsHelper;
use App\Livewire\Admin\Settings\SiteSettings;
use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\Setting;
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
