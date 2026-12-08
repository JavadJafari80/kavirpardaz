<?php

namespace Packages\Site\Http\Controllers;

use Packages\Settings\Helpers\SettingsHelper;
use App\Http\Controllers\Controller;
use Packages\Customers\Models\Lead;
use App\Services\ActivityLogger;
use Packages\Customers\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ContactController extends Controller
{
    public function __invoke()
    {
        $metaTitle = 'تماس با ما | کویر پرداز ارگ';
        $metaDescription = 'تماس با شرکت کویر پرداز ارگ در بیرجند برای مشاوره، درخواست دمو و استعلام قیمت راهکاران ابری، سپیدار و دشت.';

        return view('public.contact', [
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => route('contact'),
            'contactEmail' => SettingsHelper::get('contact_email', 'info@kavirpardaz.com'),
            'contactPhone' => SettingsHelper::get('contact_phone', '056-33331999'),
            'contactPhone2' => SettingsHelper::get('contact_phone_2', '09155612742'),
            'contactWhatsapp' => SettingsHelper::get('contact_whatsapp', ''),
            'contactBale' => SettingsHelper::get('contact_bale', ''),
            'address' => SettingsHelper::get('address', 'خراسان جنوبی، بیرجند، نبش طالقانی ۴، ساختمان بانک پاسارگاد، طبقه ۴، واحد ۷'),
            'workingHours' => SettingsHelper::get('working_hours', 'شنبه تا چهارشنبه از ساعت ۹ صبح تا ۹ شب و پنجشنبه‌ها از ساعت ۹ صبح تا ۱۴'),
            'socialInstagram' => SettingsHelper::get('social_instagram', ''),
            'socialTelegram' => SettingsHelper::get('social_telegram', ''),
            'socialLinkedin' => SettingsHelper::get('social_linkedin', ''),
        ]);
    }

    public function store(Request $request, LeadService $leadService)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:30',
            'company' => 'nullable|string|max:100',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:2000',
            'service_type' => 'nullable|in:consultation,demo,quote,support',
        ]);

        $fingerprint = hash('sha256', $validated['phone'].'|'.$validated['subject'].'|'.$validated['message']);
        if (! Cache::add('public-contact:'.$fingerprint, 1, now()->addSeconds(30))) {
            return back()->with('success', 'پیام شما با موفقیت ارسال شد. در کوتاه‌ترین زمان با شما تماس خواهیم گرفت.');
        }

        $sourceMap = [
            'consultation' => Lead::SOURCE_CONSULTATION,
            'demo' => Lead::SOURCE_DEMO,
            'quote' => Lead::SOURCE_CONFIGURATOR,
            'support' => Lead::SOURCE_WEBSITE,
        ];

        $lead = $leadService->create([
            'full_name' => $validated['name'],
            'company_name' => $validated['company'] ?? null,
            'mobile' => $validated['phone'],
            'email' => $validated['email'],
            'source' => $sourceMap[$validated['service_type'] ?? 'support'] ?? Lead::SOURCE_WEBSITE,
            'interested_service' => $validated['subject'],
            'internal_notes' => $validated['message'],
            'priority' => Lead::PRIORITY_MEDIUM,
        ]);

        ActivityLogger::log(
            'create',
            'درخواست تماس جدید از '.$validated['name'].' ('.$validated['email'].')',
            'public_contact'
        );

        return back()->with('success', 'پیام شما با موفقیت ارسال شد. در کوتاه‌ترین زمان با شما تماس خواهیم گرفت.');
    }
}
