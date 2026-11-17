<?php

namespace App\Http\Controllers\Public;

use App\Helpers\SettingsHelper;
use App\Http\Controllers\Controller;
use App\Models\PricingPlan;
use App\Models\Product;

class HomeController extends Controller
{
    public function __invoke()
    {
        $metaTitle = SettingsHelper::get('site_title', 'کویر پرداز ارگ').' | فروش و پشتیبانی نرم‌افزارهای سپیدار و دشت';
        $metaDescription = SettingsHelper::get('site_description')
            ?: 'فروش، استقرار، آموزش و پشتیبانی نرم‌افزارهای حسابداری سپیدار، دشت و سپیدار ابری با محاسبه آنلاین قیمت و صدور پیش‌فاکتور.';

        return view('public.home', [
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => route('home'),
            // داده واقعی از موتور قیمت‌گذاری برای کارت‌های معرفی
            'sepidarProduct' => $this->productByCalculator(Product::CALCULATOR_MODULE),
            'cloudProduct' => $this->productByCalculator(Product::CALCULATOR_CLOUD),
            'cloudPlans' => $this->cloudPlans(),
            'dashtVersions' => $this->dashtVersions(),
            'dashtCount' => Product::query()
                ->active()
                ->where('calculator_type', Product::CALCULATOR_DASHT)
                ->whereHas('activePricingPlan')
                ->count(),
        ]);
    }

    private function productByCalculator(string $calculator): ?Product
    {
        return Product::query()
            ->active()
            ->where('calculator_type', $calculator)
            ->whereHas('activePricingPlan')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
    }

    private function cloudPlans()
    {
        $cloud = $this->productByCalculator(Product::CALCULATOR_CLOUD);

        if (! $cloud) {
            return collect();
        }

        return PricingPlan::query()
            ->where('product_id', $cloud->id)
            ->where('is_active', true)
            ->whereIn('type', [PricingPlan::TYPE_STANDARD, PricingPlan::TYPE_CUSTOM_BUNDLE])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['name', 'description', 'slug', 'type']);
    }

    private function dashtVersions()
    {
        return Product::query()
            ->active()
            ->where('calculator_type', Product::CALCULATOR_DASHT)
            ->whereHas('activePricingPlan')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(4)
            ->get(['name', 'slug', 'short_description']);
    }
}
