<?php

namespace Tests\Feature;

use Packages\Site\Models\AboutPartner;
use Packages\Site\Models\AboutTeamMember;
use Packages\Site\Services\AboutPageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_renders_company_capabilities(): void
    {
        app(AboutPageService::class)->settings();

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

        AboutPartner::create([
            'name' => 'سپیدار سیستم',
            'description' => 'نرم‌افزار حسابداری شرکتی',
            'is_active' => true,
        ]);

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('شرکت کویر پرداز ارگ')
            ->assertSee('در کویر پرداز ارگ، با تلفیق دانش مالی، تجربه حسابداری و فناوری')
            ->assertSee('نرم‌افزارهای مالی و راهکارهای سازمانی')
            ->assertSee('حسابداری و مدیریت مالی')
            ->assertSee('مالیات، بیمه و حقوق و دستمزد')
            ->assertSee('استقرار و بهینه‌سازی فرآیندهای مالی')
            ->assertSee('آموزش، اکسل و اتوماسیون')
            ->assertSee('مشاوره کسب‌وکار و خدمات سازمانی')
            ->assertSee('نمایندگی سپیدار همکاران سیستم')
            ->assertSee('سامانه مودیان و صورتحساب الکترونیکی')
            ->assertSee('اعتماد کسب‌وکارها، حاصل تعهد، تخصص و کیفیت خدمات ماست.')
            ->assertSee('تعاونی مصرف کویر تایر')
            ->assertSee('شبکه همکاری')
            ->assertSee('محصولات و همکاری‌ها')
            ->assertSee('سپیدار سیستم')
            ->assertSee('سپیدار همکاران سیستم')
            ->assertSee('دشت همکاران سیستم')
            ->assertSee('راهکاران ابری')
            ->assertSee('مزیت‌های همکاری با کویر پرداز ارگ')
            ->assertSee('برای مدیریت بهتر کسب‌وکارتان، در کنار شما هستیم.')
            ->assertSee('درخواست مشاوره')
            ->assertSee('تماس با کارشناسان')
            ->assertSee('چارت سازمانی')
            ->assertSee('مدیر تست')
            ->assertSee('کارشناس تست')
            ->assertDontSee('۹۸٪')
            ->assertDontSee('سال تجربه امور مالی');
    }

    public function test_inactive_sections_and_items_are_hidden(): void
    {
        $settings = app(AboutPageService::class)->settings();
        $settings->update([
            'show_org_chart' => false,
            'show_partners' => false,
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
            ->assertDontSee('عضو مخفی')
            ->assertDontSee('چارت سازمانی');
    }
}
