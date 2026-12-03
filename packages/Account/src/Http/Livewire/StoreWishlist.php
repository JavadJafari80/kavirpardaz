<?php

namespace Packages\Account\Http\Livewire;

use Packages\Store\Models\StoreWishlist as Wishlist;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;

class StoreWishlist extends AccountPage
{
    #[Title('علاقه‌مندی‌های سخت‌افزار | پنل کاربری')]
    public function remove(int $productId): void
    {
        Wishlist::where('user_id', Auth::id())->where('product_id', $productId)->delete();
    }

    public function render()
    {
        $items = Wishlist::with('product.primaryImage', 'product.brand')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('livewire.account.hardware-wishlist', compact('items'));
    }
}
