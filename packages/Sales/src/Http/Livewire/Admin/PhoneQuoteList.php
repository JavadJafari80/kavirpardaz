<?php

namespace Packages\Sales\Http\Livewire\Admin;

use Packages\Sales\Models\Quote;
use Packages\Sales\Services\PhoneQuotes\PhoneQuoteAccessService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('admin.layouts.master')]
class PhoneQuoteList extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    public string $search = '';

    public string $family = '';

    public function mount(): void
    {
        abort_unless(PhoneQuoteAccessService::canManage(Auth::user()) || PhoneQuoteAccessService::canCreate(Auth::user()), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = Quote::query()
            ->phoneSupport()
            ->with(['creator'])
            ->latest('id');

        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('quote_number', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('customer_phone', 'like', $term)
                    ->orWhere('customer_company', 'like', $term);
            });
        }

        if ($this->family !== '') {
            $query->where('software_family', $this->family);
        }

        match ($this->status) {
            'awaiting_payment' => $query->whereIn('status', [Quote::STATUS_SENT, Quote::STATUS_VIEWED])
                ->whereNull('converted_order_id')
                ->where(function ($q) {
                    $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', now()->toDateString());
                }),
            'paid' => $query->where(function ($q) {
                $q->where('status', Quote::STATUS_CONVERTED)->orWhereNotNull('converted_order_id');
            }),
            'expired' => $query->where(function ($q) {
                $q->where('status', Quote::STATUS_EXPIRED)
                    ->orWhere(function ($q2) {
                        $q2->whereDate('valid_until', '<', now()->toDateString())
                            ->whereNull('converted_order_id')
                            ->where('status', '!=', Quote::STATUS_CANCELLED);
                    });
            }),
            'cancelled' => $query->where('status', Quote::STATUS_CANCELLED),
            'draft' => $query->where('status', Quote::STATUS_DRAFT),
            default => null,
        };

        return view('livewire.admin.phone-quotes.phone-quote-list', [
            'quotes' => $query->paginate(20),
            'families' => Quote::SOFTWARE_FAMILIES,
        ]);
    }
}
