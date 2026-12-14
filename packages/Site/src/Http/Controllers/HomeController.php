<?php

namespace Packages\Site\Http\Controllers;

use Packages\Settings\Helpers\SettingsHelper;
use App\Http\Controllers\Controller;
use App\Models\Content\Article;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Store\Models\StoreProduct;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function __invoke()
    {
        $metaTitle = SettingsHelper::get('site_title', 'کویر پرداز ارگ').' | نماینده فروش راهکاران ابری، سپیدار و دشت';
        $metaDescription = SettingsHelper::get('site_description')
            ?: 'شرکت کویر پرداز ارگ؛ نماینده فروش راهکاران ابری، سپیدار و دشت با استقرار آنلاین و حضوری، آموزش و پشتیبانی تخصصی.';

        $homeArticlesLimit = (int) SettingsHelper::get('home_articles_count', 3);
        if ($homeArticlesLimit < 1) {
            $homeArticlesLimit = 3;
        }
        if ($homeArticlesLimit > 12) {
            $homeArticlesLimit = 12;
        }

        $latestArticles = Cache::remember('home.latest_articles', 300, function () use ($homeArticlesLimit) {
            return Article::query()
                ->forHomepage()
                ->with(['category:id,name,slug'])
                ->limit($homeArticlesLimit)
                ->get();
        });

        $featuredHardware = Cache::remember('home.featured_hardware', 300, function () {
            return StoreProduct::query()
                ->where('publish_status', StoreProduct::PUBLISH_PUBLISHED)
                ->where('show_in_shop', true)
                ->with(['primaryImage', 'brand:id,name,slug'])
                ->orderByDesc('is_featured')
                ->orderByDesc('id')
                ->limit(10)
                ->get();
        });

        $cloudProduct = $this->productByCalculator(Product::CALCULATOR_CLOUD);

        return view('public.home', [
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => route('home'),
            'bodyClass' => 'kpa-page-home',
            'sepidarProduct' => $this->productByCalculator(Product::CALCULATOR_MODULE),
            'cloudProduct' => $cloudProduct,
            'cloudPlans' => $this->cloudPlans($cloudProduct),
            'dashtVersions' => $this->dashtVersions(),
            'dashtCount' => Product::query()
                ->active()
                ->where('calculator_type', Product::CALCULATOR_DASHT)
                ->whereHas('activePricingPlan')
                ->count(),
            'latestArticles' => $latestArticles,
            'featuredHardware' => $featuredHardware,
            'rahkaranCloud' => Product::query()->published()->where('slug', 'rahkaran-cloud')->first(),
            'rahkaranOnPremise' => Product::query()->published()->where('slug', 'rahkaran-on-premise')->first(),
            'videoCourses' => $this->videoCourses(),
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

    private function cloudPlans(?Product $cloud)
    {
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

    private function videoCourses()
    {
        if (! class_exists(\Packages\Education\Models\Course::class) || ! Schema::hasTable('edu_courses')) {
            return collect();
        }

        return Cache::remember('home.video_courses', 300, function () {
            return \Packages\Education\Models\Course::query()
                ->where('is_published', true)
                ->with('category:id,name,slug')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->limit(12)
                ->get();
        });
    }

    private function dashtVersions()
    {
        return Product::query()
            ->active()
            ->where('calculator_type', Product::CALCULATOR_DASHT)
            ->whereHas('activePricingPlan')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['name', 'slug', 'short_description', 'hero_image']);
    }
}
