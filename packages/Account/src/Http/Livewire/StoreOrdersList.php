<?php

namespace Packages\Account\Http\Livewire;

use Packages\Store\Models\StoreOrder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

class StoreOrdersList extends AccountPage
{
    use WithPagination;

    #[Title('سفارش‌های فروشگاه سخت‌افزار | پنل کاربری')]
    public function render()
    {
        $user = Auth::user();
        $orders = StoreOrder::query()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if ($user->phone) {
                    $q->orWhere('buyer_mobile', $user->phone);
                }
            })
            ->latest()
            ->paginate(10);

        return view('livewire.account.store-orders-list', compact('orders'));
    }
}
