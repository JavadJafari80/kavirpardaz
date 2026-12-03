<?php

namespace Packages\Account\Http\Livewire;

use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Services\Account\AccountService;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

class PaymentsList extends AccountPage
{
    use WithPagination;

    public string $statusFilter = '';

    public string $kindFilter = '';

    public function updating($name): void
    {
        if (in_array($name, ['statusFilter', 'kindFilter'])) {
            $this->resetPage();
        }
    }

    #[Title('پرداخت‌ها و تراکنش‌ها | پنل کاربری')]
    public function render()
    {
        $query = app(AccountService::class)->paymentsQueryFor(auth()->user())
            ->with('order');

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->kindFilter !== '') {
            $query->whereHas('order', fn ($q) => $q->where('source', $this->kindFilter));
        }

        return view('livewire.account.payments-list', [
            'payments' => $query->orderByDesc('created_at')->paginate(10),
            'statuses' => Payment::STATUSES,
            'kindLabels' => [
                Order::SOURCE_CHECKOUT => 'خرید نرم‌افزار',
                Order::SOURCE_QUOTE => 'پیش‌فاکتور',
                Order::SOURCE_MANUAL => 'ثبت دستی',
                Order::SOURCE_CONSULTATION => 'جلسه مشاوره',
            ],
        ]);
    }
}
