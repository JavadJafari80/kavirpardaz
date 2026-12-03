<?php

namespace Packages\Pricing\Http\Controllers;

use App\Http\Controllers\Controller;
use Packages\Catalog\Services\SoftwareHubService;

class PricingController extends Controller
{
    public function __construct(private SoftwareHubService $hub) {}

    /**
     * Software products selection hub.
     */
    public function __invoke()
    {
        $products = $this->hub->hubProducts();
        $categories = $this->hub->hubCategories($products);

        $cards = $products->map(function ($product) {
            return [
                'product' => $product,
                'meta' => $this->hub->resolveCard($product),
                'image' => $this->hub->imageUrl($product),
            ];
        });

        return view('public.pricing', [
            'metaTitle' => 'راهکار مناسب کسب‌وکار خود را انتخاب کنید | کویر پرداز ارگ',
            'metaDescription' => 'محصولات نرم‌افزاری کویر پرداز ارگ را بررسی کنید و متناسب با نیاز کسب‌وکارتان، راهکار مناسب را انتخاب کنید؛ از سپیدار و دشت تا راهکاران.',
            'canonicalUrl' => route('pricing'),
            'products' => $products,
            'categories' => $categories,
            'cards' => $cards,
        ]);
    }

    /**
     * Legacy multi-product quote wizard (kept for advanced combined quotes).
     */
    public function configurator()
    {
        return view('public.pricing-configurator', [
            'metaTitle' => 'پیکربندی ترکیبی قیمت و پیش‌فاکتور',
            'metaDescription' => 'پیکربندی سفارشی چندمحصولی و محاسبه قیمت ترکیبی برای دریافت پیش‌فاکتور آنلاین.',
            'canonicalUrl' => route('pricing.configurator'),
        ]);
    }
}
