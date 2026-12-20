<?php

namespace App\Http\Controllers\Public;

use Packages\Settings\Helpers\SettingsHelper;
use App\Http\Controllers\Controller;
use Packages\Customers\Models\Lead;
use Packages\Catalog\Models\Product;
use App\Services\ActivityLogger;
use App\Services\Content\RahkaranCloudCatalog;
use App\Services\Content\RahkaranPageContent;
use Packages\Customers\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RahkaranController extends Controller
{
    public function cloud(RahkaranPageContent $content)
    {
        return $this->show('cloud', $content);
    }

    public function onPremise(RahkaranPageContent $content)
    {
        return $this->show('on-premise', $content);
    }

    public function inquire(Request $request, LeadService $leadService, RahkaranPageContent $content)
    {
        $validated = $request->validate([
            'variant' => 'required|in:cloud,on-premise',
            'request_type' => 'nullable|in:consultation,quote,demo',
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:30',
            'company' => 'nullable|string|max:100',
            'message' => 'nullable|string|max:2000',
            'website' => 'nullable|max:0', // honeypot
        ], [
            'website.max' => 'ارسال نامعتبر تشخیص داده شد.',
        ]);

        if (filled($request->input('website'))) {
            throw ValidationException::withMessages([
                'name' => 'ارسال نامعتبر تشخیص داده شد.',
            ]);
        }

        $product = $content->publishedProductFor($validated['variant']);
        abort_unless($product, 404);

        $label = $product->name;
        $requestType = $validated['request_type'] ?? 'consultation';
        $requestLabel = match ($requestType) {
            'quote' => 'استعلام',
            'demo' => 'درخواست دمو',
            default => 'درخواست مشاوره',
        };

        $leadService->create([
            'full_name' => $validated['name'],
            'company_name' => $validated['company'] ?? null,
            'mobile' => $validated['phone'],
            'email' => null,
            'source' => Lead::SOURCE_CONSULTATION,
            'product_id' => $product->id,
            'interested_service' => $requestLabel.' '.$label,
            'internal_notes' => trim(($validated['message'] ?? '')."\n[منبع: صفحه معرفی ".$label.' | نوع درخواست: '.$requestLabel.']'),
            'priority' => Lead::PRIORITY_MEDIUM,
        ]);

        ActivityLogger::log(
            'create',
            'درخواست مشاوره راهکاران ('.$label.') از '.$validated['name'],
            'public_rahkaran'
        );

        return back()
            ->with('success', 'درخواست شما ثبت شد. کارشناسان کویر پرداز ارگ به‌زودی با شما تماس می‌گیرند.')
            ->withFragment('rahkaran-inquire');
    }

    private function show(string $variant, RahkaranPageContent $content)
    {
        $product = $content->publishedProductFor($variant);
        abort_unless($product, 404);

        $page = $content->for($variant);
        $contactPhone = $product->contact_phone ?: SettingsHelper::get('contact_phone', '');

        return view('public.products.rahkaran.show', [
            'metaTitle' => $page['meta_title'],
            'metaDescription' => $page['meta_description'],
            'canonicalUrl' => route($page['route']),
            'variant' => $variant,
            'page' => $page,
            'product' => $product,
            'contactPhone' => $contactPhone,
            'contactPhoneTel' => preg_replace('/\D+/', '', (string) $contactPhone),
            'sibling' => $content->sibling($variant),
            'catalog' => $variant === 'cloud' ? app(RahkaranCloudCatalog::class)->catalog() : null,
        ]);
    }
}
