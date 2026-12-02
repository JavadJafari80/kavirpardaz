<?php

namespace App\Http\Controllers\Public;

use App\Helpers\SettingsHelper;
use App\Http\Controllers\Controller;
use App\Services\Content\AboutPageService;

class AboutController extends Controller
{
    public function __invoke(AboutPageService $about)
    {
        $payload = $about->publicPayload();
        $settings = $payload['settings'];
        $siteTitle = SettingsHelper::get('site_title', 'کویر پرداز ارگ');

        return view('public.about', [
            'settings' => $settings,
            'stats' => $payload['stats'],
            'values' => $payload['values'],
            'partners' => $payload['partners'],
            'chartRoots' => $payload['chartRoots'],
            'milestones' => $payload['milestones'],
            'metaTitle' => $settings->meta_title ?: ('درباره ما | '.$siteTitle),
            'metaDescription' => $settings->meta_description
                ?: SettingsHelper::get('site_description', 'معرفی شرکت کویر پرداز ارگ'),
            'canonicalUrl' => route('about'),
            'ogImage' => $settings->introImageUrl(),
            'bodyClass' => 'kpa-page-about',
        ]);
    }
}
