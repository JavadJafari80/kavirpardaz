<?php

namespace Packages\Site\Http\Controllers;

use App\Http\Controllers\Controller;
use Packages\Customers\Models\Lead;
use Packages\Customers\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NewsletterController extends Controller
{
    public function store(Request $request, LeadService $leadService)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        if (! Cache::add('public-newsletter:'.hash('sha256', $validated['email']), 1, now()->addMinutes(2))) {
            return back()->with('success', 'ایمیل شما برای دریافت اخبار ثبت شد.');
        }

        $leadService->create([
            'full_name' => 'مشترک خبرنامه',
            'email' => $validated['email'],
            'source' => Lead::SOURCE_WEBSITE,
            'interested_service' => 'عضویت در خبرنامه',
            'internal_notes' => 'درخواست عضویت در خبرنامه از فوتر سایت.',
            'priority' => Lead::PRIORITY_LOW,
        ]);

        return back()->with('success', 'ایمیل شما برای دریافت اخبار ثبت شد.');
    }
}
