<?php

namespace Packages\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\TaxRate;

class ProductController extends Controller
{
    /**
     * The product price calculator. This is the single entry point per
     * product; the old listing/detail pages redirect here (or home).
     */
    public function pricing($slug)
    {
        $product = Product::active()
            ->where('slug', $slug)
            ->with(['images', 'category', 'currentPrice'])
            ->firstOrFail();

        if ($product->isInquiryOnly() || isset(Product::LANDING_ROUTES[$product->slug])) {
            return redirect()->to($product->publicUrl());
        }

        $plans = $product->pricingPlans()
            ->where('is_active', true)
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->get();

        abort_if($plans->isEmpty(), 404);

        $metaTitle = 'قیمت '.$product->name;
        $metaDescription = $product->short_description
            ?? 'محاسبه آنلاین قیمت '.$product->name.' با انتخاب ماژول‌ها و امکانات جانبی.';

        return view('public.products.pricing', [
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => route('products.price', ['slug' => $slug]),
            'product' => $product,
            'plans' => $plans,
            'plan' => $plans->first(),
            'taxRates' => TaxRate::active()->get(),
        ]);
    }

    /**
     * Legacy product detail URLs redirect to the product's calculator.
     */
    public function redirectToPrice($slug)
    {
        $product = Product::active()->where('slug', $slug)->first();

        if ($product) {
            if ($product->isInquiryOnly() || isset(Product::LANDING_ROUTES[$product->slug])) {
                return redirect()->to($product->publicUrl(), 301);
            }

            if ($product->activePricingPlan) {
                return redirect()->to(route('products.price', ['slug' => $product->slug]), 301);
            }
        }

        return $this->redirectToHome();
    }

    /**
     * Legacy listing URLs redirect to the homepage (the mega menu replaces
     * the listing).
     */
    public function redirectToHome()
    {
        return redirect()->to(route('home'), 301);
    }
}
