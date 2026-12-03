<?php

namespace Packages\Site;

use App\Modules\ModuleServiceProvider;
use Livewire\Livewire;
use Packages\Site\Http\Livewire\Admin\AboutPageManager;

class SiteServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Site';
    }

    protected function bootModule(): void
    {
        if ($this->resourceEnabled('views')) {
            $views = $this->packagePath().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
            if (is_dir($views)) {
                $this->app['view']->addLocation($views);
            }
        }

        if (! $this->resourceEnabled('livewire')) {
            return;
        }

        Livewire::component('admin.about.about-page-manager', AboutPageManager::class);
    }
}
