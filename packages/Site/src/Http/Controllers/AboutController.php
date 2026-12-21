<?php

namespace Packages\Site\Http\Controllers;

use Packages\Settings\Helpers\SettingsHelper;
use App\Http\Controllers\Controller;
use Packages\Catalog\Models\Product;
use Packages\Site\Services\AboutPageService;

class AboutController extends Controller
{
    public function __invoke(AboutPageService $about)
    {
        $payload = $about->publicPayload();
        $settings = $payload['settings'];
        $siteTitle = SettingsHelper::get('site_title', 'کویر پرداز ارگ');
        $contactPhone = (string) SettingsHelper::get('contact_phone', '056-33331999');

        $sepidar = Product::query()
            ->active()
            ->where('calculator_type', Product::CALCULATOR_MODULE)
            ->whereHas('activePricingPlan')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        $dasht = Product::query()
            ->active()
            ->where('calculator_type', Product::CALCULATOR_DASHT)
            ->whereHas('activePricingPlan')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        $kavirTireLogo = is_file(public_path('img/partners/kavir-tire.png'))
            ? asset('img/partners/kavir-tire.png')
            : null;

        return view('public.about', [
            'settings' => $settings,
            'partners' => $payload['partners'],
            'chartRoots' => $payload['chartRoots'],
            'contactPhone' => $contactPhone,
            'contactPhoneTel' => preg_replace('/\D+/', '', $contactPhone),
            'kavirTireLogo' => $kavirTireLogo,
            'software' => [
                [
                    'key' => 'sepidar',
                    'name' => 'سپیدار همکاران سیستم',
                    'kicker' => 'حسابداری شرکتی',
                    'lead' => 'برای شرکت‌های بازرگانی، خدماتی، تولیدی و پیمانکاری؛ یکپارچه‌سازی عملیات مالی، فروش، انبار و حقوق و دستمزد.',
                    'url' => $sepidar ? route('products.price', ['slug' => $sepidar->slug]) : route('pricing'),
                    'logo' => asset('img/partners/sepidar.png'),
                    'points' => ['کدینگ و اسناد مالی', 'فروش و سامانه مودیان', 'انبار و کنترل موجودی'],
                ],
                [
                    'key' => 'dasht',
                    'name' => 'دشت همکاران سیستم',
                    'kicker' => 'فروشگاهی و اصناف',
                    'lead' => 'برای فروش روزانه، کنترل موجودی، صندوق فروشگاهی و تسویه مشتریان در خرده‌فروشی، عمده‌فروشی و پخش.',
                    'url' => $dasht ? route('products.price', ['slug' => $dasht->slug]) : route('pricing'),
                    'logo' => asset('img/partners/dasht.png'),
                    'points' => ['صندوق و فروش روزانه', 'بارکد و موجودی کالا', 'نسخه‌های تخصصی اصناف'],
                ],
                [
                    'key' => 'rahkaran',
                    'name' => 'راهکاران ابری',
                    'kicker' => 'ERP سازمانی',
                    'lead' => 'مدیریت یکپارچه مالی، فروش، تدارکات، تولید و سرمایه انسانی بر بستر ابر؛ مسیر همکاری از مشاوره آغاز می‌شود.',
                    'url' => route('products.rahkaran.cloud'),
                    'logo' => asset('img/partners/rahkaran.png'),
                    'points' => ['مالی و حسابداری سازمانی', 'فروش، پخش و تدارکات', 'تولید، بها و سرمایه انسانی'],
                ],
            ],
            'metaTitle' => 'درباره ما | '.$siteTitle,
            'metaDescription' => 'کویر پرداز ارگ؛ راهکارهای یکپارچه مالی، حسابداری، مالیات و نرم‌افزارهای سازمانی برای کسب‌وکارهای تولیدی، بازرگانی و خدماتی.',
            'canonicalUrl' => route('about'),
            'ogImage' => $settings->introImageUrl(),
            'bodyClass' => 'kpa-page-about',
        ]);
    }
}
