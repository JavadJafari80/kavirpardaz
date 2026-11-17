<?php

namespace Sadad;

use Illuminate\Support\ServiceProvider;

class SadadServiceProvider extends ServiceProvider
{
    /**
     * The livewire components
     */
    public array $components = [];

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/config.php', 'sadad');
        $this->app->bind('Sadad', function ($app) {
            return new Sadad;
        });
    }
}
