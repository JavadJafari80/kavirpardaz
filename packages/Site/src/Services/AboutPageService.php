<?php

namespace Packages\Site\Services;

use Packages\Site\Models\AboutMilestone;
use Packages\Site\Models\AboutPartner;
use Packages\Site\Models\AboutSetting;
use Packages\Site\Models\AboutStat;
use Packages\Site\Models\AboutTeamMember;
use Packages\Site\Models\AboutValue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class AboutPageService
{
    public const CACHE_KEY = 'about.page.payload';

    public function settings(): AboutSetting
    {
        return AboutSetting::query()->firstOrCreate([], $this->defaultSettings());
    }

    /**
     * @return array<string, mixed>
     */
    public function publicPayload(): array
    {
        return Cache::remember(self::CACHE_KEY, 600, function () {
            $settings = $this->settings();

            $chartRoots = AboutTeamMember::query()
                ->active()
                ->where('show_in_chart', true)
                ->whereNull('parent_id')
                ->with([
                    'children' => fn ($q) => $q->where('show_in_chart', true)->with([
                        'children' => fn ($q2) => $q2->where('show_in_chart', true)->with([
                            'children' => fn ($q3) => $q3->where('show_in_chart', true),
                        ]),
                    ]),
                ])
                ->get();

            return [
                'settings' => $settings,
                'stats' => AboutStat::query()->active()->get(),
                'values' => AboutValue::query()->active()->get(),
                'partners' => AboutPartner::query()->active()->get(),
                'chartRoots' => $chartRoots,
                'milestones' => AboutMilestone::query()->active()->get(),
            ];
        });
    }

    public function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveSettings(
        array $data,
        $introImage = null,
        bool $removeIntroImage = false,
        $ctaImage = null,
        bool $removeCtaImage = false
    ): AboutSetting {
        $settings = $this->settings();
        $oldImage = $settings->intro_image;
        $oldCta = $settings->cta_image;

        $settings->fill(collect($data)->except(['intro_image', 'cta_image'])->all());

        if ($introImage) {
            $path = $introImage->store('about', 'public');
            $settings->intro_image = $path;
            if ($oldImage && $oldImage !== $path) {
                Storage::disk('public')->delete($oldImage);
            }
        } elseif ($removeIntroImage && $oldImage) {
            Storage::disk('public')->delete($oldImage);
            $settings->intro_image = null;
        }

        if ($ctaImage) {
            $path = $ctaImage->store('about/cta', 'public');
            $settings->cta_image = $path;
            if ($oldCta && $oldCta !== $path) {
                Storage::disk('public')->delete($oldCta);
            }
        } elseif ($removeCtaImage && $oldCta) {
            Storage::disk('public')->delete($oldCta);
            $settings->cta_image = null;
        }

        $settings->save();
        $this->flushCache();

        return $settings;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultSettings(): array
    {
        return [
            'hero_badge' => 'درباره ما',
            'hero_title' => 'کویر پرداز ارگ، همراهی مطمئن در مسیر رشد کسب‌وکار شما',
            'hero_subtitle' => 'ما با ارائه راهکارهای نوین نرم‌افزاری و سخت‌افزاری، به کسب‌وکارها کمک می‌کنیم تا فرآیندهای خود را هوشمندانه مدیریت کنند و با اطمینان بیشتری رشد کنند.',
            'hero_button_label' => 'بیشتر با ما آشنا شوید',
            'hero_button_url' => '#about-mission',
            'intro_title' => 'درباره شرکت کویر پرداز ارگ',
            'intro_body' => 'ما با ارائه راهکارهای نوین نرم‌افزاری و سخت‌افزاری، به کسب‌وکارها کمک می‌کنیم تا فرآیندهای خود را هوشمندانه مدیریت کنند و با اطمینان بیشتری رشد کنند.',
            'mission' => 'ارائه راهکارهای هوشمند، قابل‌اعتماد و کاربردی برای رشد پایدار کسب‌وکارها با تکیه بر تخصص، کیفیت و پشتیبانی واقعی.',
            'vision' => 'تبدیل شدن به یکی از معتبرترین مجموعه‌های ارائه‌دهنده راهکارهای نرم‌افزاری و سخت‌افزاری در کشور.',
            'show_stats' => true,
            'show_values' => false,
            'values_title' => 'ارزش‌های ما',
            'values_subtitle' => '',
            'show_partners' => true,
            'partners_title' => 'همکاران و شرکای تجاری',
            'partners_subtitle' => '',
            'show_team' => false,
            'team_title' => 'تیم ما',
            'team_subtitle' => '',
            'team_all_label' => '',
            'team_all_url' => '',
            'show_org_chart' => true,
            'org_chart_title' => 'چارت سازمانی',
            'show_timeline' => true,
            'timeline_title' => 'مسیر رشد ما',
            'timeline_subtitle' => '',
            'show_cta' => true,
            'cta_title' => 'ما آماده همکاری با شما هستیم',
            'cta_body' => 'برای دریافت مشاوره تخصصی و شروع همکاری با ما در ارتباط باشید.',
            'cta_button_label' => 'تماس با ما',
            'cta_button_url' => '/contact',
            'meta_title' => 'درباره شرکت کویر پرداز ارگ',
            'meta_description' => 'آشنایی با شرکت کویر پرداز ارگ؛ نماینده فروش راهکاران ابری، سپیدار و دشت با استقرار آنلاین و حضوری.',
        ];
    }
}
