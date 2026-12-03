<?php

namespace Packages\Store\Http\Livewire\Public;

use Packages\Store\Http\Livewire\Public\Concerns\DispatchesStoreCartUpdates;
use Packages\Store\Services\StoreCartService;
use Livewire\Component;

class CartPage extends Component
{
    use DispatchesStoreCartUpdates;

    public function updateQty(int $itemId, int $qty, StoreCartService $carts): void
    {
        $cart = $carts->resolveCart(request());
        $carts->updateQuantity($cart, $itemId, $qty);
        $this->broadcastStoreCartUpdated();
    }

    public function remove(int $itemId, StoreCartService $carts): void
    {
        $cart = $carts->resolveCart(request());
        $carts->removeItem($cart, $itemId);
        $this->broadcastStoreCartUpdated();
    }

    public function render(StoreCartService $carts)
    {
        $cart = $carts->resolveCart(request());
        $totals = $carts->totals($cart);

        return view('livewire.public.shop.cart-page', [
            'cart' => $cart->load(['items.product.primaryImage', 'items.variation']),
            'totals' => $totals,
        ])->layout('layouts.public');
    }
}
