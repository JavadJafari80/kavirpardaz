<?php

namespace App\Livewire\Account;

use App\Models\Hardware\HwWishlist;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;

class HardwareWishlist extends AccountPage
{
    #[Title('علاقه‌مندی‌های سخت‌افزار | پنل کاربری')]
    public function remove(int $productId): void
    {
        HwWishlist::where('user_id', Auth::id())->where('product_id', $productId)->delete();
    }

    public function render()
    {
        $items = HwWishlist::with('product.primaryImage', 'product.brand')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('livewire.account.hardware-wishlist', compact('items'));
    }
}
