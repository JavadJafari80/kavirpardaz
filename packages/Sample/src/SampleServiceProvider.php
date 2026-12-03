<?php

namespace Packages\Sample;

use App\Modules\ModuleServiceProvider;
use Livewire\Livewire;
use Packages\Sample\Livewire\Ping;

class SampleServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Sample';
    }

    protected function bootModule(): void
    {
        if (! $this->resourceEnabled('livewire')) {
            return;
        }

        Livewire::component('sample.ping', Ping::class);
    }
}
