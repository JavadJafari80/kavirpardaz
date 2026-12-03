<?php

namespace App\Providers;

use Packages\Settings\Helpers\SettingsHelper;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {

        //

    }

    public function boot(): void
    {

        $this->app->booted(function () {

            try {

                if (Schema::hasTable('settings')) {

                    SettingsHelper::loadToConfig();

                    SettingsHelper::syncMaintenanceMode();

                }

            } catch (\Throwable) {

                //

            }

        });

    }

}
