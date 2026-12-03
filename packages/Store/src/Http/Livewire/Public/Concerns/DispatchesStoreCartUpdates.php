<?php

namespace Packages\Store\Http\Livewire\Public\Concerns;

trait DispatchesStoreCartUpdates
{
    protected function broadcastStoreCartUpdated(): void
    {
        $this->dispatch('store-cart-updated');
    }
}
