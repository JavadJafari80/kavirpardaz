<?php

namespace Packages\Account;

use App\Modules\ModuleServiceProvider;

class AccountServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Account';
    }

    protected function bootModule(): void
    {
        if (! $this->resourceEnabled('views')) {
            return;
        }

        $views = $this->packagePath().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
        if (is_dir($views)) {
            $this->app['view']->addLocation($views);
        }
    }
}
