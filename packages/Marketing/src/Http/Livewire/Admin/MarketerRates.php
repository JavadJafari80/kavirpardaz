<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Marketing\Models\MarketerCommissionRate;
use Packages\Catalog\Models\Product;
use App\Models\User;
use Packages\Marketing\Services\CommissionRateService;
use Livewire\Component;
use Livewire\WithPagination;

class MarketerRates extends Component
{
    use WithPagination;

    public string $marketerSearch = '';

    public ?int $marketer_user_id = null;

    public ?int $product_id = null;

    public string $rate_percent = '';

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function save(CommissionRateService $rates): void
    {
        $this->validate([
            'marketer_user_id' => 'required|exists:users,id',
            'product_id' => 'required|exists:products,id',
            'rate_percent' => 'required|numeric|min:0|max:100',
        ]);

        $marketer = User::query()->findOrFail($this->marketer_user_id);
        $product = Product::query()->findOrFail($this->product_id);

        $rates->setMarketerRate($marketer, $product, $this->rate_percent, auth()->user(), $this->is_active);

        $this->reset(['marketer_user_id', 'product_id', 'rate_percent']);
        session()->flash('success', 'نرخ اختصاصی ذخیره شد.');
        $this->resetPage();
    }

    public function render()
    {
        $rates = MarketerCommissionRate::query()
            ->with(['marketer', 'product'])
            ->when($this->marketerSearch !== '', function ($q) {
                $term = '%'.$this->marketerSearch.'%';
                $q->whereHas('marketer', function ($u) use ($term) {
                    $u->where('name', 'like', $term)->orWhere('phone', 'like', $term);
                });
            })
            ->orderByDesc('id')
            ->paginate(20);

        $marketers = User::query()
            ->whereHas('marketerProfile', function ($q) {
                $q->whereIn('status', [
                    \Packages\Marketing\Models\MarketerProfile::STATUS_AWAITING_CONTACT,
                    \Packages\Marketing\Models\MarketerProfile::STATUS_NEGOTIATING,
                    \Packages\Marketing\Models\MarketerProfile::STATUS_FINAL_CONTRACT_PENDING,
                    \Packages\Marketing\Models\MarketerProfile::STATUS_MANAGER_APPROVAL_PENDING,
                    \Packages\Marketing\Models\MarketerProfile::STATUS_APPROVED,
                ]);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'phone']);

        $products = Product::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('livewire.admin.marketer.marketer-rates', [
            'rates' => $rates,
            'marketers' => $marketers,
            'products' => $products,
        ])->layout('admin.layouts.master');
    }
}