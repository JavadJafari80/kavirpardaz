<?php

namespace Packages\Nfc;

use App\Modules\ModuleServiceProvider;
use Livewire\Livewire;
use Packages\Nfc\Http\Livewire\Account\CardList as AccountCardList;
use Packages\Nfc\Http\Livewire\Account\CardShow as AccountCardShow;
use Packages\Nfc\Http\Livewire\Admin\CardForm;
use Packages\Nfc\Http\Livewire\Admin\CardList;
use Packages\Nfc\Http\Livewire\Admin\CardShow;
use Packages\Nfc\Http\Livewire\Admin\Dashboard;
use Packages\Nfc\Http\Livewire\Admin\ModuleSettings;
use Packages\Nfc\Http\Livewire\Admin\NotificationSettings;
use Packages\Nfc\Http\Livewire\Admin\Reports;
use Packages\Nfc\Http\Livewire\Admin\Tables\TransactionsTable;
use Packages\Nfc\Http\Livewire\Admin\TemplateList;
use Packages\Nfc\Http\Livewire\Admin\TransactionList;
use Packages\Nfc\Http\Livewire\Admin\TransactionShow;

class NfcServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Nfc';
    }

    protected function bootModule(): void
    {
        if ($this->resourceEnabled('views')) {
            $views = $this->packagePath().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
            if (is_dir($views)) {
                $this->app['view']->addLocation($views);
            }
        }

        if ($this->resourceEnabled('livewire')) {
            Livewire::component('admin.nfc.dashboard', Dashboard::class);
            Livewire::component('admin.nfc.card-list', CardList::class);
            Livewire::component('admin.nfc.card-form', CardForm::class);
            Livewire::component('admin.nfc.card-show', CardShow::class);
            Livewire::component('admin.nfc.transaction-list', TransactionList::class);
            Livewire::component('admin.nfc.transaction-show', TransactionShow::class);
            Livewire::component('admin.nfc.transactions-table', TransactionsTable::class);
            Livewire::component('admin.nfc.reports', Reports::class);
            Livewire::component('admin.nfc.template-list', TemplateList::class);
            Livewire::component('admin.nfc.notification-settings', NotificationSettings::class);
            Livewire::component('admin.nfc.module-settings', ModuleSettings::class);
            Livewire::component('account.nfc.card-list', AccountCardList::class);
            Livewire::component('account.nfc.card-show', AccountCardShow::class);
        }
    }
}
