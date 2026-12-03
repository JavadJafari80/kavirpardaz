<?php

namespace App\Livewire\Admin\Hardware;

use App\Models\Hardware\HwProduct;
use App\Models\Hardware\HwProductReview;
use Packages\Sales\Models\Order;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.admin.hardware.dashboard', [
            'productCount' => HwProduct::count(),
            'publishedCount' => HwProduct::where('publish_status', HwProduct::PUBLISH_PUBLISHED)->count(),
            'lowStock' => HwProduct::where('manage_stock', true)->whereColumn('stock_qty', '<=', 'low_stock_threshold')->count(),
            'orderCount' => Order::where('source', Order::SOURCE_HARDWARE)->count(),
            'paidTotal' => Order::where('source', Order::SOURCE_HARDWARE)->where('payment_status', Order::PAYMENT_PAID)->sum('total_amount'),
            'pendingReviews' => HwProductReview::where('status', 'pending')->count(),
            'recentOrders' => Order::where('source', Order::SOURCE_HARDWARE)->latest()->limit(8)->get(),
        ])->extends('admin.layouts.master')->section('main');
    }
}
