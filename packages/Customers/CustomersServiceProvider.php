<?php

namespace Packages\Customers;

use App\Modules\ModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Livewire;
use Packages\Customers\Http\Livewire\CustomerDetail;
use Packages\Customers\Http\Livewire\CustomerList;
use Packages\Customers\Http\Livewire\CustomersTable;
use Packages\Customers\Http\Livewire\LeadList;
use Packages\Customers\Http\Livewire\LeadsTable;
use Packages\Customers\Models\Customer;
use Packages\Customers\Models\Lead;

class CustomersServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Customers';
    }

    protected function bootModule(): void
    {
        Relation::morphMap([
            'App\\Models\\Customer' => Customer::class,
            'App\\Models\\Lead' => Lead::class,
        ]);

        if ($this->resourceEnabled('views')) {
            $views = $this->packagePath().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
            if (is_dir($views)) {
                $this->app['view']->addLocation($views);
            }
        }

        if (! $this->resourceEnabled('livewire')) {
            return;
        }

        Livewire::component('admin.crm.customer-list', CustomerList::class);
        Livewire::component('admin.crm.customer-detail', CustomerDetail::class);
        Livewire::component('admin.crm.customers-table', CustomersTable::class);
        Livewire::component('admin.crm.lead-list', LeadList::class);
        Livewire::component('admin.crm.leads-table', LeadsTable::class);
    }
}
