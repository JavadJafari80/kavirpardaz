<?php

namespace App\Livewire\Public\Shop\Concerns;

trait DispatchesStoreCartUpdates
{
    protected function broadcastStoreCartUpdated(): void
    {
        $this->dispatch('store-cart-updated');
    }
}
