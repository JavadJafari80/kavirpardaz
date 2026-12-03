<?php

namespace Packages\Store\Http\Livewire\Admin;

use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreProductReview;
use Packages\Store\Models\StoreOrder;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.admin.store.dashboard', [
            'productCount' => StoreProduct::count(),
            'publishedCount' => StoreProduct::where('publish_status', StoreProduct::PUBLISH_PUBLISHED)->count(),
            'lowStock' => StoreProduct::where('manage_stock', true)->whereColumn('stock_qty', '<=', 'low_stock_threshold')->count(),
            'orderCount' => StoreOrder::query()->count(),
            'paidTotal' => StoreOrder::query()->where('payment_status', StoreOrder::PAYMENT_PAID)->sum('total_amount'),
            'pendingReviews' => StoreProductReview::where('status', 'pending')->count(),
            'recentOrders' => StoreOrder::query()->latest()->limit(8)->get(),
        ])->layout('admin.layouts.master');
    }
}
