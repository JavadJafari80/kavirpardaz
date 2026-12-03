<?php

namespace Packages\Catalog\Http\Livewire;

use Packages\Catalog\Models\Discount;
use App\Services\ActivityLogger;
use Livewire\Component;

class DiscountList extends Component
{
    public $discounts = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $code = '';

    public string $type = 'percentage';

    public float $value = 0;

    public float $minOrderAmount = 0;

    public ?float $maxDiscountAmount = null;

    public ?int $usageLimit = null;

    public string $effectiveFrom = '';

    public string $effectiveTo = '';

    public bool $requiresAuthorization = false;

    public bool $isActive = true;

    public function mount(): void
    {
        $this->load();
        $this->effectiveFrom = today()->toDateString();
    }

    public function load(): void
    {
        $this->discounts = Discount::orderBy('id', 'desc')->get();
    }

    public function openForm(?int $discountId = null): void
    {
        $this->resetValidation();
        $this->editingId = $discountId;
        $this->code = '';
        $this->type = 'percentage';
        $this->value = 0;
        $this->minOrderAmount = 0;
        $this->maxDiscountAmount = null;
        $this->usageLimit = null;
        $this->effectiveFrom = today()->toDateString();
        $this->effectiveTo = '';
        $this->requiresAuthorization = false;
        $this->isActive = true;

        if ($discountId) {
            $discount = Discount::findOrFail($discountId);
            $this->code = $discount->code ?? '';
            $this->type = $discount->type;
            $this->value = (float) $discount->value;
            $this->minOrderAmount = (float) $discount->min_order_amount;
            $this->maxDiscountAmount = $discount->max_discount_amount ? (float) $discount->max_discount_amount : null;
            $this->usageLimit = $discount->usage_limit;
            $this->effectiveFrom = $discount->effective_from ? $discount->effective_from->format('Y-m-d') : today()->toDateString();
            $this->effectiveTo = $discount->effective_to ? $discount->effective_to->format('Y-m-d') : '';
            $this->requiresAuthorization = (bool) $discount->requires_authorization;
            $this->isActive = (bool) $discount->is_active;
        }

        $this->showForm = true;
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function rules(): array
    {
        return [
            'code' => 'nullable|string|max:50|unique:discounts,code,'.($this->editingId ?? 'NULL').',id',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'effective_from' => 'required|date',
        ];
    }

    protected $messages = [
        'code.unique' => 'این کد تخفیف قبلاً ثبت شده است.',
        'value.required' => 'مقدار تخفیف الزامی است.',
        'type.required' => 'نوع تخفیف الزامی است.',
    ];

    public function saveDiscount(): void
    {
        $this->validate();

        try {
            $data = [
                'type' => $this->type,
                'value' => $this->value,
                'min_order_amount' => $this->minOrderAmount,
                'max_discount_amount' => $this->maxDiscountAmount,
                'usage_limit' => $this->usageLimit,
                'effective_from' => $this->effectiveFrom,
                'effective_to' => $this->effectiveTo ?: null,
                'requires_authorization' => $this->requiresAuthorization,
                'is_active' => $this->isActive,
            ];

            if ($this->code !== '') {
                $data['code'] = $this->code;
            }

            if ($this->editingId) {
                $discount = Discount::findOrFail($this->editingId);
                $discount->update($data);
                ActivityLogger::log('update', 'ویرایش تخفیف: '.$this->code, 'pricing', $discount);
                session()->flash('success', 'تخفیف بروزرسانی شد.');
            } else {
                $discount = Discount::create($data);
                ActivityLogger::log('create', 'ایجاد تخفیف: '.$this->code, 'pricing', $discount);
                session()->flash('success', 'تخفیف جدید ایجاد شد.');
            }

            $this->closeForm();
            $this->load();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره تخفیف.');
        }
    }

    public function toggleDiscount(int $discountId): void
    {
        $discount = Discount::findOrFail($discountId);
        $discount->update(['is_active' => ! $discount->is_active]);
        ActivityLogger::log('update', 'تغییر وضعیت تخفیف: '.$discount->code, 'pricing', $discount);
        session()->flash('success', 'وضعیت تخفیف تغییر کرد.');
        $this->load();
    }

    public function deleteDiscount(int $discountId): void
    {
        $discount = Discount::findOrFail($discountId);
        $code = $discount->code;
        $discount->delete();
        ActivityLogger::log('delete', 'حذف تخفیف: '.$code, 'pricing');
        session()->flash('success', 'تخفیف حذف شد.');
        $this->load();
    }

    public function render()
    {
        return view('livewire.admin.catalog.discount-list')
            ->layout('admin.layouts.master');
    }
}
