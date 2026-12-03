<?php

namespace Tests\Feature;

use Packages\Site\Models\AboutMilestone;
use Packages\Site\Models\AboutPartner;
use Packages\Site\Models\AboutStat;
use Packages\Site\Models\AboutTeamMember;
use Packages\Site\Services\AboutPageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_renders_managed_content(): void
    {
        app(AboutPageService::class)->settings();

        AboutStat::create([
            'icon' => 'fas fa-users',
            'value' => '+۵۰۰',
            'label' => 'مشتری',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        AboutPartner::create([
            'name' => 'شریک تست',
            'description' => 'همکار نمونه',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $ceo = AboutTeamMember::create([
            'name' => 'مدیر تست',
            'role_title' => 'مدیرعامل',
            'level' => 1,
            'linkedin_url' => 'https://linkedin.com/in/test',
            'is_active' => true,
            'show_in_chart' => true,
        ]);

        AboutTeamMember::create([
            'parent_id' => $ceo->id,
            'name' => 'کارشناس تست',
            'role_title' => 'پشتیبانی',
            'level' => 2,
            'is_active' => true,
            'show_in_chart' => true,
        ]);

        AboutMilestone::create([
            'year_label' => '۱۳۹۵',
            'title' => 'تأسیس شرکت',
            'icon' => 'fas fa-rocket',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('کویر پرداز ارگ، همراهی مطمئن')
            ->assertSee('مأموریت ما')
            ->assertSee('چشم‌انداز ما')
            ->assertSee('+۵۰۰')
            ->assertSee('شریک تست')
            ->assertSee('چارت سازمانی')
            ->assertSee('مدیر تست')
            ->assertSee('کارشناس تست')
            ->assertSee('تأسیس شرکت')
            ->assertSee('ما آماده همکاری با شما هستیم');
    }

    public function test_inactive_sections_and_items_are_hidden(): void
    {
        $settings = app(AboutPageService::class)->settings();
        $settings->update([
            'show_partners' => false,
            'show_team' => false,
            'show_org_chart' => false,
            'show_timeline' => false,
        ]);
        app(AboutPageService::class)->flushCache();

        AboutPartner::create([
            'name' => 'شریک مخفی',
            'is_active' => true,
        ]);

        AboutTeamMember::create([
            'name' => 'عضو مخفی',
            'role_title' => 'تست',
            'is_active' => true,
            'show_in_chart' => true,
        ]);

        $this->get(route('about'))
            ->assertOk()
            ->assertDontSee('شریک مخفی')
            ->assertDontSee('عضو مخفی');
    }
}
