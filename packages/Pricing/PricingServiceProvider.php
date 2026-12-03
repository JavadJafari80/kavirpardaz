<?php

namespace Packages\Pricing;

use App\Modules\ModuleServiceProvider;
use Livewire\Livewire;
use Packages\Pricing\Http\Livewire\Admin\BundleQuestionManager;
use Packages\Pricing\Http\Livewire\Admin\PricingPlanManager;
use Packages\Pricing\Http\Livewire\Public\CloudPricing;
use Packages\Pricing\Http\Livewire\Public\DashtPricing;
use Packages\Pricing\Http\Livewire\Public\ModulePricing;
use Packages\Pricing\Http\Livewire\Public\PricingConfigurator;

class PricingServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Pricing';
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

        Livewire::component('public.module-pricing', ModulePricing::class);
        Livewire::component('public.dasht-pricing', DashtPricing::class);
        Livewire::component('public.cloud-pricing', CloudPricing::class);
        Livewire::component('public.pricing-configurator', PricingConfigurator::class);
        Livewire::component('admin.catalog.pricing-plan-manager', PricingPlanManager::class);
        Livewire::component('admin.catalog.bundle-question-manager', BundleQuestionManager::class);
    }
}
