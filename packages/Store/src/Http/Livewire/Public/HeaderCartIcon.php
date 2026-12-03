<?php

namespace Packages\Store\Http\Livewire\Public;

use Packages\Store\Services\StoreCartService;
use Livewire\Attributes\On;
use Livewire\Component;

class HeaderCartIcon extends Component
{
    public string $variant = 'icon';

    public int $count = 0;

    public function mount(): void
    {
        $this->refreshCount();
    }

    #[On('store-cart-updated')]
    public function refreshCount(): void
    {
        $carts = app(StoreCartService::class);
        $this->count = $carts->itemCount($carts->resolveCart(request()));
    }

    public function render()
    {
        return view('livewire.public.shop.header-cart-icon');
    }
}
