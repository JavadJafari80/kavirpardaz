<?php

namespace Packages\Account\Http\Livewire;

use Packages\Sales\Models\Quote;
use App\Services\Account\AccountService;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

class InvoicesList extends AccountPage
{
    use WithPagination;

    #[Title('پیش‌فاکتورها | پنل کاربری')]
    public function render()
    {
        return view('livewire.account.invoices-list', [
            'quotes' => app(AccountService::class)->quotesQueryFor(auth()->user())
                ->with(['customer'])
                ->orderByDesc('created_at')
                ->paginate(8),
            'statuses' => Quote::STATUSES,
        ]);
    }
}
