<?php

namespace Packages\Catalog\Http\Livewire;

use Packages\Catalog\Models\PriceList;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductPrice;
use App\Services\ActivityLogger;
use Livewire\Component;

class PriceListManager extends Component
{
    public $priceLists = [];

    public bool $showList = true;

    public bool $showItems = false;

    public bool $listFormOpen = false;

    public bool $itemFormOpen = false;

    public ?PriceList $editingList = null;

    public string $listName = '';

    public string $listSlug = '';

    public string $listDescription = '';

    public bool $listIsDefault = false;

    public bool $listIsActive = true;

    public int $priceListId = 0;

    public int $productId = 0;

    public float $priceAmount = 0;

    public string $effectiveFrom = '';

    public string $effectiveTo = '';

    public ?int $editingItemId = null;

    public $items = [];

    public function mount(): void
    {
        $this->loadLists();
    }

    public function loadLists(): void
    {
        $this->priceLists = PriceList::with('items.product')->orderBy('is_default', 'desc')->orderBy('name')->get();
        $this->showList = true;
        $this->showItems = false;
    }

    public function openListForm(?int $listId = null): void
    {
        $this->resetValidation();
        $this->listFormOpen = true;
        $this->editingList = $listId ? PriceList::findOrFail($listId) : null;

        if ($this->editingList) {
            $this->listName = $this->editingList->name;
            $this->listSlug = $this->editingList->slug;
            $this->listDescription = $this->editingList->description ?? '';
            $this->listIsDefault = (bool) $this->editingList->is_default;
            $this->listIsActive = (bool) $this->editingList->is_active;
        } else {
            $this->listName = '';
            $this->listSlug = '';
            $this->listDescription = '';
            $this->listIsDefault = false;
            $this->listIsActive = true;
        }

        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeListForm(): void
    {
        $this->listFormOpen = false;
        $this->editingList = null;
        $this->resetValidation();
        $this->reset(['listName', 'listSlug', 'listDescription', 'listIsDefault', 'listIsActive']);
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function rules(): array
    {
        return [
            'listName' => 'required|string|max:200',
            'listSlug' => 'required|string|max:200|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/|unique:price_lists,slug,'.($this->editingList?->id ?? 'NULL').',id',
        ];
    }

    protected $messages = [
        'listName.required' => 'نام فهرست قیمت الزامی است.',
        'listSlug.required' => 'نامک فهرست قیمت الزامی است.',
        'listSlug.unique' => 'این نامک قبلاً استفاده شده است.',
    ];

    public function saveList(): void
    {
        $this->validate();

        try {
            if ($this->editingList) {
                $this->editingList->update([
                    'name' => $this->listName,
                    'slug' => $this->listSlug,
                    'description' => $this->listDescription,
                    'is_default' => $this->listIsDefault,
                    'is_active' => $this->listIsActive,
                ]);
                ActivityLogger::log('update', 'ویرایش فهرست قیمت: '.$this->listName, 'pricing', $this->editingList);
                session()->flash('success', 'فهرست قیمت بروزرسانی شد.');
            } else {
                $list = PriceList::create([
                    'name' => $this->listName,
                    'slug' => $this->listSlug,
                    'description' => $this->listDescription,
                    'is_default' => $this->listIsDefault,
                    'is_active' => $this->listIsActive,
                ]);
                ActivityLogger::log('create', 'ایجاد فهرست قیمت: '.$this->listName, 'pricing', $list);
                session()->flash('success', 'فهرست قیمت جدید ایجاد شد.');
            }

            $this->closeListForm();
            $this->loadLists();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره فهرست قیمت.');
        }
    }

    public function toggleList(int $listId): void
    {
        $list = PriceList::findOrFail($listId);
        $list->update(['is_active' => ! $list->is_active]);
        session()->flash('success', 'وضعیت فهرست قیمت تغییر کرد.');
        $this->loadLists();
    }

    public function deleteList(int $listId): void
    {
        $list = PriceList::findOrFail($listId);
        $name = $list->name;
        $list->delete();
        session()->flash('success', 'فهرست قیمت حذف شد.');
        $this->loadLists();
    }

    public function manageItems(int $listId): void
    {
        $this->priceListId = $listId;
        $this->loadItems();
        $this->showList = false;
        $this->showItems = true;
    }

    public function backToLists(): void
    {
        $this->showList = true;
        $this->showItems = false;
    }

    public function loadItems(): void
    {
        $this->items = ProductPrice::with('product')
            ->where('price_list_id', $this->priceListId)
            ->orderBy('effective_from', 'desc')
            ->get();
    }

    public function openItemForm(?int $itemId = null): void
    {
        $this->itemFormOpen = true;
        $this->editingItemId = $itemId;
        $this->productId = 0;
        $this->priceAmount = 0;
        $this->effectiveFrom = today()->toDateString();
        $this->effectiveTo = '';

        if ($itemId) {
            $item = ProductPrice::findOrFail($itemId);
            $this->productId = (int) $item->product_id;
            $this->priceAmount = (float) $item->amount;
            $this->effectiveFrom = $item->effective_from ? $item->effective_from->format('Y-m-d') : today()->toDateString();
            $this->effectiveTo = $item->effective_to ? $item->effective_to->format('Y-m-d') : '';
        }

        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeItemForm(): void
    {
        $this->itemFormOpen = false;
        $this->editingItemId = null;
        $this->resetValidation();
        $this->reset(['productId', 'priceAmount', 'effectiveFrom', 'effectiveTo']);
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function saveItem(): void
    {
        $this->validate([
            'productId' => 'required|exists:products,id',
            'priceAmount' => 'required|numeric|min:0',
            'effectiveFrom' => 'required|date',
        ]);

        try {
            if ($this->editingItemId) {
                ProductPrice::where('id', $this->editingItemId)->update([
                    'product_id' => $this->productId,
                    'amount' => $this->priceAmount,
                    'effective_from' => $this->effectiveFrom,
                    'effective_to' => $this->effectiveTo ?: null,
                ]);
                session()->flash('success', 'قیمت محصول بروزرسانی شد.');
            } else {
                ProductPrice::create([
                    'price_list_id' => $this->priceListId,
                    'product_id' => $this->productId,
                    'amount' => $this->priceAmount,
                    'effective_from' => $this->effectiveFrom,
                    'effective_to' => $this->effectiveTo ?: null,
                    'created_by' => auth()->id(),
                ]);
                session()->flash('success', 'قیمت جدید برای محصول ثبت شد.');
            }

            $this->closeItemForm();
            $this->loadItems();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره قیمت.');
        }
    }

    public function deleteItem(int $itemId): void
    {
        ProductPrice::findOrFail($itemId)->delete();
        session()->flash('success', 'رکورد قیمت حذف شد.');
        $this->loadItems();
    }

    public function render()
    {
        return view('livewire.admin.catalog.price-list-manager', [
            'products' => Product::active()->orderBy('name')->get(),
        ])->layout('admin.layouts.master');
    }
}
