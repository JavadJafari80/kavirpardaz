<?php

namespace Packages\Settings;

use App\Modules\ModuleServiceProvider;

class SettingsServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Settings';
    }
}
