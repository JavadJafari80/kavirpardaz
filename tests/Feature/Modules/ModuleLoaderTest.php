<?php

namespace Tests\Feature\Modules;

use App\Modules\IncompleteModuleException;
use App\Modules\ModuleManager;
use Livewire\Exceptions\ComponentNotFoundException;
use Livewire\Mechanisms\ComponentRegistry;
use Packages\Sample\Livewire\Ping;
use Sadad\SadadServiceProvider;
use Tests\TestCase;

class ModuleLoaderTest extends TestCase
{
    public function test_disabled_modules_leave_existing_routes_and_register_nothing(): void
    {
        $this->assertTrue($this->app['router']->has('home'));
        $this->assertTrue($this->app['router']->has('login'));
        $this->assertTrue($this->app['router']->has('admin.dashboard'));
        $this->assertFalse($this->app['router']->has('sample.ping'));
        $this->assertFalse(view()->exists('sample::ping'));
        $this->assertSame(['Articles', 'Consultation', 'Store', 'Catalog', 'Pricing', 'Customers', 'Sales', 'Marketing', 'Site', 'Settings', 'Account'], app(ModuleManager::class)->registered());
        $this->assertTrue($this->app['router']->has('articles.index'));
        $this->assertCount(1, $this->routesNamed('articles.index'));
        $this->assertTrue($this->app['router']->has('consultation.booking'));
        $this->assertCount(1, $this->routesNamed('consultation.booking'));
        $this->assertTrue($this->app['router']->has('affiliate'));
        $this->assertCount(1, $this->routesNamed('affiliate'));
        $this->assertTrue($this->app['router']->has('admin.marketer.dashboard'));
        $this->assertCount(1, $this->routesNamed('admin.marketer.dashboard'));
        $this->assertTrue($this->app['router']->has('home'));
        $this->assertCount(1, $this->routesNamed('home'));
        $this->assertTrue($this->app['router']->has('about'));
        $this->assertCount(1, $this->routesNamed('about'));
        $this->assertTrue($this->app['router']->has('admin.about-page'));
        $this->assertCount(1, $this->routesNamed('admin.about-page'));
        $this->assertNotNull($this->app->getProvider(SadadServiceProvider::class));
        $this->assertNotNull($this->app->getProvider(\Packages\Articles\ArticlesServiceProvider::class));
        $this->assertSame([], glob(base_path('packages/Sample/database/migrations/*.php')) ?: []);
        $this->assertArrayNotHasKey($this->sampleMigrationPath(), $this->migrationPaths());
    }

    public function test_omitted_enabled_flag_does_not_turn_a_module_on(): void
    {
        config()->set('modules.modules.Sample', ['routes' => true]);

        app(ModuleManager::class)->registerConfigured();

        $this->assertFalse($this->app['router']->has('sample.ping'));
        $this->assertSame(['Articles', 'Consultation', 'Store', 'Catalog', 'Pricing', 'Customers', 'Sales', 'Marketing', 'Site', 'Settings', 'Account'], app(ModuleManager::class)->registered());
    }

    public function test_enabled_sample_registers_its_own_resources_once(): void
    {
        config()->set('modules.modules.Sample', true);

        $manager = app(ModuleManager::class);
        $manager->registerConfigured();
        $manager->registerConfigured();

        $this->assertSame(['Articles', 'Consultation', 'Store', 'Catalog', 'Pricing', 'Customers', 'Sales', 'Marketing', 'Site', 'Settings', 'Account', 'Sample'], $manager->registered());
        $this->assertTrue($this->app['router']->has('home'));
        $this->assertTrue($this->app['router']->has('sample.ping'));
        $this->assertCount(1, $this->routesNamed('sample.ping'));
        $this->assertTrue(view()->exists('sample::ping'));
        $this->assertArrayHasKey($this->sampleMigrationPath(), $this->migrationPaths());
        $this->assertSame(Ping::class, app(ComponentRegistry::class)->getClass('sample.ping'));

        $this->get('/_sample/ping')->assertOk()->assertSee('sample-pong');
    }

    public function test_module_resources_can_be_enabled_independently(): void
    {
        config()->set('modules.modules.Sample', [
            'enabled' => true,
            'routes' => false,
            'admin_routes' => false,
            'views' => true,
            'migrations' => false,
            'translations' => false,
            'config' => false,
            'livewire' => false,
            'commands' => false,
        ]);

        app(ModuleManager::class)->registerConfigured();

        $this->assertFalse($this->app['router']->has('sample.ping'));
        $this->assertTrue(view()->exists('sample::ping'));
        $this->assertArrayNotHasKey($this->sampleMigrationPath(), $this->migrationPaths());

        $this->expectException(ComponentNotFoundException::class);
        app(ComponentRegistry::class)->getClass('sample.ping');
    }

    public function test_enabled_module_without_a_provider_stops_the_loader(): void
    {
        config()->set('modules.modules.Ghost', true);

        $this->expectException(IncompleteModuleException::class);
        $this->expectExceptionMessage('Packages\\Ghost\\GhostServiceProvider');

        app(ModuleManager::class)->registerConfigured();
    }

    public function test_sadad_package_is_not_loaded_as_a_business_module(): void
    {
        config()->set('modules.modules.Sadad', true);

        try {
            app(ModuleManager::class)->registerConfigured();
            $this->fail('The Sadad gateway package must not be registered through the module loader.');
        } catch (IncompleteModuleException $exception) {
            $this->assertSame('Sadad', $exception->module);
            $this->assertSame('Packages\\Sadad\\SadadServiceProvider', $exception->provider);
        }

        $this->assertNotNull($this->app->getProvider(SadadServiceProvider::class));
        $this->assertNotContains('Sadad', app(ModuleManager::class)->registered());
    }

    /**
     * @return array<string, true>
     */
    private function migrationPaths(): array
    {
        $paths = [];

        foreach (app('migrator')->paths() as $path) {
            $paths[$this->normalizePath($path)] = true;
        }

        return $paths;
    }

    private function sampleMigrationPath(): string
    {
        return $this->normalizePath(base_path('packages/Sample/database/migrations'));
    }

    private function normalizePath(string $path): string
    {
        $real = realpath($path);

        return str_replace('\\', '/', $real !== false ? $real : $path);
    }

    /**
     * @return list<\Illuminate\Routing\Route>
     */
    private function routesNamed(string $name): array
    {
        return array_values(array_filter(
            iterator_to_array($this->app['router']->getRoutes()),
            fn ($route) => $route->getName() === $name
        ));
    }
}
