<?php

namespace App\Modules;

use Illuminate\Contracts\Foundation\Application;

class ModuleManager
{
    /**
     * منابعی که هر ماژول می‌تواند جداگانه روشن یا خاموش کند.
     *
     * @var list<string>
     */
    public const RESOURCES = [
        'routes',
        'admin_routes',
        'views',
        'migrations',
        'translations',
        'config',
        'livewire',
        'commands',
    ];

    /** @var array<string, true> */
    private array $registered = [];

    public function __construct(private readonly Application $app) {}

    public function registerConfigured(): void
    {
        $names = [];

        foreach (config('modules.order', []) as $name) {
            $names[] = (string) $name;
        }

        foreach (array_keys(config('modules.modules', [])) as $name) {
            $name = (string) $name;
            if (! in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        foreach ($names as $name) {
            $this->registerModule($name);
        }
    }

    public function registerModule(string $name): void
    {
        if (isset($this->registered[$name]) || ! $this->isEnabled($name)) {
            return;
        }

        $providerClass = $this->providerClass($name);

        if (! class_exists($providerClass)) {
            throw new IncompleteModuleException($name, $providerClass);
        }

        $this->app->instance('modules.runtime.'.$name, $this->runtimeFor($name));

        if (! $this->app->getProvider($providerClass)) {
            $this->app->register($providerClass);
        }

        $this->registered[$name] = true;
    }

    /**
     * @return list<string>
     */
    public function registered(): array
    {
        return array_keys($this->registered);
    }

    public function isEnabled(string $name): bool
    {
        $config = config('modules.modules.'.$name);

        if (is_bool($config)) {
            return $config;
        }

        if (is_array($config)) {
            return (bool) ($config['enabled'] ?? false);
        }

        return false;
    }

    /**
     * @return array<string, bool>
     */
    public function runtimeFor(string $name): array
    {
        $config = config('modules.modules.'.$name);
        $allResources = $config === true;
        $runtime = [];

        foreach (self::RESOURCES as $resource) {
            if ($allResources) {
                $runtime[$resource] = true;
            } elseif (is_array($config)) {
                $runtime[$resource] = (bool) ($config[$resource] ?? true);
            } else {
                $runtime[$resource] = false;
            }
        }

        return $runtime;
    }

    private function providerClass(string $name): string
    {
        if (! preg_match('/^[A-Z][A-Za-z0-9]{0,40}$/', $name)) {
            throw new IncompleteModuleException($name, 'invalid module name');
        }

        return 'Packages\\'.$name.'\\'.$name.'ServiceProvider';
    }
}
