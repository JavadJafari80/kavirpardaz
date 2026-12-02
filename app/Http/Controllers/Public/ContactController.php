<?php

namespace App\Http\Controllers\Public;

use App\Helpers\SettingsHelper;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\ActivityLogger;
use App\Services\LeadService;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function __invoke()
    {
        $metaTitle = 'تماس با ما';
        $metaDescription = 'تماس با شرکت کویر پرداز ارگ برای مشاوره، درخواست نمایشگاهی و استعلام قیمت';

        return view('public.contact', [
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => route('contact'),
            'contactEmail' => SettingsHelper::get('contact_email', 'info@kavirpardazarg.ir'),
            'contactPhone' => SettingsHelper::get('contact_phone', '۰۲۱-۸۸۸۸۱۲۳۴'),
            'contactPhone2' => SettingsHelper::get('contact_phone_2', ''),
            'contactWhatsapp' => SettingsHelper::get('contact_whatsapp', ''),
            'contactBale' => SettingsHelper::get('contact_bale', ''),
            'address' => SettingsHelper::get('address', 'تهران، خیابان شریعتی، پلاک ۱۲۳'),
            'workingHours' => SettingsHelper::get('working_hours', ''),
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

        $sourceMap = [
            'consultation' => Lead::SOURCE_CONSULTATION,
            'demo' => Lead::SOURCE_DEMO,
            'quote' => Lead::SOURCE_CONFIGURATOR,
            'support' => Lead::SOURCE_WEBSITE,
        ];

        $lead = $leadService->create([
            'full_name' => $validated['name'],
            'company_name' => $validated['company'],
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
