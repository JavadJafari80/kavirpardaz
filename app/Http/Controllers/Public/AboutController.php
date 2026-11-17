<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;

class AboutController extends Controller
{
    public function __invoke()
    {
        $metaTitle = 'درباره شرکت کویر پرداز ارگ';
        $metaDescription = 'معرفی شرکت کویر پرداز ارگ، ارائه‌دهنده نرم‌افزارهای حسابداری، پیاده‌سازی، آموزش و پشتیبانی فنی';

        $companyInfo = collect([
            'title' => 'کویـر پرداز ارگ',
            'subtitle' => 'ارائه‌دهنده راه‌حل‌های حسابداری',
            'description' => 'شرکت کویر پرداز ارگ فعالیت در صنعت نرم‌افزارهای حسابداری را آغاز نموده و با بهره‌گیری از تیم متخصص و تجربه عملیاتی، خدمات با کیفیت را به مشتریان ارائه می‌دهد.',
            'mission' => 'ارائه راه‌حل‌های حسابداری پیشرفته، قابل‌اعتماد و با هزینه منطقی برای سازمان‌ها و کسب‌وکارها.',
            'vision' => 'تبوّؤ مقام پیشرو در صنعت نرم‌افزارهای حسابداری کشور و ارائه خدمات با کیفیت جهانی.',
            'values' => [
                'اعتماد و امانت',
                'کیفیت و دقت',
                'پشتیبانی مستمر',
                'نوآوری و توسعه',
            ],
        ]);

        $teamMembers = collect([
            [
                'name' => 'مدیر عامل',
                'role' => 'راهبری استراتژیک',
                'bio' => 'مسئول راهبری کلان و توسعه استراتژیک شرکت.',
            ],
            [
                'name' => 'مدیر فنی',
                'role' => 'توسعه نرم‌افزار',
                'bio' => 'مسئول طراحی و پیاده‌سازی سیستم‌های حسابداری.',
            ],
            [
                'name' => 'مدیر پشتیبانی',
                'role' => 'خدمات مشتری',
                'bio' => 'مسئول ارائه پشتیبانی فنی و خدمات پس از فروش.',
            ],
        ]);

        return view('public.about', [
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => route('about'),
            'companyInfo' => $companyInfo,
            'teamMembers' => $teamMembers,
        ]);
    }
}
