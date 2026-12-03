<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use Packages\Marketing\Models\MarketerOrder;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Title('سفارش‌های من | پنل بازاریاب')]
class OrdersIndex extends MarketerPage
{
    #[Url]
    public string $status = '';

    #[Url]
    public string $q = '';

    public ?string $flashNotice = null;

    #[On('notify')]
    public function onNotify(string $type = 'success', string $message = ''): void
    {
        if ($type === 'success') {
            session()->flash('success', $message);
        } else {
            session()->flash('error', $message);
        }
    }

    public function render()
    {
        return view('livewire.marketer.orders-index', [
            'filters' => [
                'search' => $this->q,
                'status' => $this->status,
            ],
            'statuses' => MarketerOrder::STATUSES,
        ]);
    }
}
