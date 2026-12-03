<?php

namespace App\Modules;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

abstract class ModuleServiceProvider extends ServiceProvider
{
    abstract public function moduleName(): string;

    public function register(): void
    {
        if (! $this->resourceEnabled('config')) {
            return;
        }

        $config = $this->packagePath().DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'config.php';

        if (is_file($config)) {
            $this->mergeConfigFrom($config, $this->configKey());
        }
    }

    public function boot(): void
    {
        $base = $this->packagePath();
        $loadedRoutes = false;

        if ($this->resourceEnabled('routes')) {
            $routes = $base.DIRECTORY_SEPARATOR.'routes'.DIRECTORY_SEPARATOR.'web.php';
            if (is_file($routes)) {
                $this->loadRoutesFrom($routes);
                $loadedRoutes = true;
            }
        }

        if ($this->resourceEnabled('admin_routes')) {
            $routes = $base.DIRECTORY_SEPARATOR.'routes'.DIRECTORY_SEPARATOR.'admin.php';
            if (is_file($routes)) {
                $this->loadRoutesFrom($routes);
                $loadedRoutes = true;
            }
        }

        if ($loadedRoutes && ! $this->app->routesAreCached()) {
            $this->app['router']->getRoutes()->refreshNameLookups();
            $this->app['router']->getRoutes()->refreshActionLookups();
        }

        if ($this->resourceEnabled('views')) {
            $views = $base.DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
            if (is_dir($views)) {
                $this->loadViewsFrom($views, $this->viewNamespace());
            }
        }

        if ($this->resourceEnabled('migrations')) {
            $migrations = $base.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations';
            if (is_dir($migrations)) {
                $this->loadMigrationsFrom($migrations);
            }
        }

        if ($this->resourceEnabled('translations')) {
            $lang = $base.DIRECTORY_SEPARATOR.'lang';
            if (is_dir($lang)) {
                $this->loadTranslationsFrom($lang, $this->viewNamespace());
            }
        }

        $this->bootModule();
    }

    protected function bootModule(): void
    {
        //
    }

    protected function resourceEnabled(string $resource): bool
    {
        $runtime = $this->app['modules.runtime.'.$this->moduleName()] ?? [];

        return (bool) ($runtime[$resource] ?? false);
    }

    protected function packagePath(): string
    {
        $directory = dirname((new \ReflectionClass($this))->getFileName());

        if (basename($directory) === 'src') {
            return dirname($directory);
        }

        if (basename($directory) === 'Providers' && basename(dirname($directory)) === 'src') {
            return dirname($directory, 2);
        }

        return $directory;
    }

    protected function viewNamespace(): string
    {
        return Str::kebab($this->moduleName());
    }

    protected function configKey(): string
    {
        return Str::kebab($this->moduleName());
    }
}
