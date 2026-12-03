<?php

namespace Packages\Catalog\Http\Livewire;

use Packages\Catalog\Models\TaxRate;
use App\Services\ActivityLogger;
use Livewire\Component;

class TaxRateList extends Component
{
    public $taxRates = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public float $rate = 0;

    public string $effectiveFrom = '';

    public string $effectiveTo = '';

    public bool $isActive = true;

    public function mount(): void
    {
        $this->load();
        $this->effectiveFrom = today()->toDateString();
    }

    public function load(): void
    {
        $this->taxRates = TaxRate::orderBy('id', 'desc')->get();
    }

    public function openForm(?int $taxRateId = null): void
    {
        $this->resetValidation();
        $this->editingId = $taxRateId;
        $this->name = '';
        $this->rate = 0;
        $this->effectiveFrom = today()->toDateString();
        $this->effectiveTo = '';
        $this->isActive = true;

        if ($taxRateId) {
            $rate = TaxRate::findOrFail($taxRateId);
            $this->name = $rate->name;
            $this->rate = (float) $rate->rate;
            $this->effectiveFrom = $rate->effective_from ? $rate->effective_from->format('Y-m-d') : today()->toDateString();
            $this->effectiveTo = $rate->effective_to ? $rate->effective_to->format('Y-m-d') : '';
            $this->isActive = (bool) $rate->is_active;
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
            'name' => 'required|string|max:200',
            'rate' => 'required|numeric|min:0|max:100',
            'effective_from' => 'required|date',
        ];
    }

    protected $messages = [
        'name.required' => 'نام نرخ مالیات الزامی است.',
        'rate.required' => 'نرخ درصدی الزامی است.',
        'rate.max' => 'نرخ نمی‌تواند بیشتر از ۱۰۰ درصد باشد.',
    ];

    public function saveTaxRate(): void
    {
        $this->validate();

        try {
            if ($this->editingId) {
                $rate = TaxRate::findOrFail($this->editingId);
                $rate->update([
                    'name' => $this->name,
                    'rate' => $this->rate,
                    'effective_from' => $this->effectiveFrom,
                    'effective_to' => $this->effectiveTo ?: null,
                    'is_active' => $this->isActive,
                ]);
                ActivityLogger::log('update', 'ویرایش نرخ مالیات: '.$this->name, 'pricing', $rate);
                session()->flash('success', 'نرخ مالیات بروزرسانی شد.');
            } else {
                $rate = TaxRate::create([
                    'name' => $this->name,
                    'rate' => $this->rate,
                    'effective_from' => $this->effectiveFrom,
                    'effective_to' => $this->effectiveTo ?: null,
                    'is_active' => $this->isActive,
                ]);
                ActivityLogger::log('create', 'ایجاد نرخ مالیات: '.$this->name, 'pricing', $rate);
                session()->flash('success', 'نرخ مالیات جدید ایجاد شد.');
            }

            $this->closeForm();
            $this->load();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره نرخ مالیات.');
        }
    }

    public function toggleTaxRate(int $taxRateId): void
    {
        $rate = TaxRate::findOrFail($taxRateId);
        $rate->update(['is_active' => ! $rate->is_active]);
        ActivityLogger::log('update', 'تغییر وضعیت نرخ مالیات: '.$rate->name, 'pricing', $rate);
        session()->flash('success', 'وضعیت نرخ مالیات تغییر کرد.');
        $this->load();
    }

    public function deleteTaxRate(int $taxRateId): void
    {
        $rate = TaxRate::findOrFail($taxRateId);
        $name = $rate->name;
        $rate->delete();
        ActivityLogger::log('delete', 'حذف نرخ مالیات: '.$name, 'pricing');
        session()->flash('success', 'نرخ مالیات حذف شد.');
        $this->load();
    }

    public function render()
    {
        return view('livewire.admin.catalog.tax-rate-list')
            ->layout('admin.layouts.master');
    }
}
