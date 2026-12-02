<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\LeadService;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function store(Request $request, LeadService $leadService)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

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
