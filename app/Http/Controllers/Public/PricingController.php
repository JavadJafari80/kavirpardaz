<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\TaxRate;

class PricingController extends Controller
{
    public function __invoke()
    {
        $metaTitle = 'پیکربندی قیمت و درخواست مشاوره';
        $metaDescription = 'پیکربندی سفارشی نرم‌افزارهای حسابداری و محاسبه قیمت بر اساس نیازهای سازمانی شما';

        $mainProducts = Product::active()
            ->whereIn('type', [Product::TYPE_MAIN, Product::TYPE_SOFTWARE])
            ->with(['images', 'category'])
            ->get();

        $packages = ProductPackage::active()->with('products')->get();
        $taxRates = TaxRate::active()->get();

        return view('public.pricing', [
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => route('pricing'),
            'mainProducts' => $mainProducts,
            'packages' => $packages,
            'taxRates' => $taxRates,
        ]);
    }
}
