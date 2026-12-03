@section('title', 'فهرست‌های قیمت' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
    {{-- Price lists panel --}}
    <div wire:loading.remove.delay class="kp-page-header">
        <div>
            <h4 class="kp-page-title">فهرست‌های قیمت</h4>
            <p class="kp-page-subtitle">مدیریت فهرست‌های قیمت و قیمت‌های مؤثر به تاریخ</p>
        </div>
        <div class="flex gap-2">
            @if($showItems)
                <button type="button" wire:click="backToLists()" class="btn-kp-ghost">
                    <i class="fas fa-arrow-right"></i>
                    <span>بازگشت به فهرست‌ها</span>
                </button>
            @else
                <button type="button" wire:click="openListForm()" class="btn-kp-primary">
                    <i class="fas fa-plus"></i>
                    <span>فهرست جدید</span>
                </button>
            @endif
        </div>
    </div>

    <div class="p-4">
        @if(session()->has('success'))
            <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
        @endif
        @if(session()->has('error'))
            <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
        @endif

        @if($showList)
            @if($priceLists->isEmpty())
                <div class="empty-state-kp">
                    <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7m0 0v1a1 1 0 011 1h4a1 1 0 011 1v5m4.891-11.498L9 13m9-4l-8 6m6-6l8 6"></path>
                    </svg>
                    <h3>هیچ فهرست قیمتی ثبت نشده است</h3>
                    <p>ابتدا یک فهرست قیمت ایجاد کنید.</p>
                </div>
            @else
                <div class="kp-table-toolbar">
                    <span class="kp-table-count">{{ $priceLists->count() }} فهرست قیمت</span>
                </div>
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                        <tr>
                            <th class="kp-col-id">#</th>
                            <th>نام فهرست</th>
                            <th style="width: 180px;">نامک</th>
                            <th style="width: 110px;">پیش‌فرض</th>
                            <th style="width: 110px;">وضعیت</th>
                            <th style="width: 130px;">تعداد قیمت‌ها</th>
                            <th class="kp-col-actions">عملیات</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($priceLists as $list)
                            <tr>
                                <td class="kp-cell-id">{{ $list->id }}</td>
                                <td class="kp-cell-title">{{ $list->name }}</td>
                                <td class="kp-cell-muted"><span dir="ltr">{{ $list->slug }}</span></td>
                                <td>
                                    @if($list->is_default)
                                        <span class="badge-kp badge-kp-gold">پیش‌فرض</span>
                                    @else
                                        <span class="kp-cell-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge-kp {{ $list->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                        {{ $list->is_active ? 'فعال' : 'غیرفعال' }}
                                    </span>
                                </td>
                                <td class="kp-cell-num">{{ number_format($list->items->count()) }}</td>
                                <td>
                                    <div class="kp-row-actions">
                                        <button type="button" wire:click="manageItems({{ $list->id }})"
                                                class="kp-icon-btn kp-icon-btn--edit" title="مدیریت قیمت‌ها">
                                            <i class="fas fa-list"></i>
                                        </button>
                                        <button type="button" wire:click="openListForm({{ $list->id }})"
                                                class="kp-icon-btn kp-icon-btn--toggle" title="ویرایش">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <button type="button" wire:click="toggleList({{ $list->id }})"
                                                class="kp-icon-btn kp-icon-btn--toggle" title="{{ $list->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                            <i class="fas fa-{{ $list->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                        </button>
                                        <button type="button" onclick="return confirm('آیا از حذف این فهرست قیمت مطمئن هستید؟')" wire:click="deleteList({{ $list->id }})"
                                                class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            <div class="kp-table-toolbar">
                <div>
                    <span class="kp-cell-title">{{ $priceLists->firstWhere('id', $priceListId)?->name ?? 'فهرست قیمت' }}</span>
                    <span class="kp-table-count">{{ $items->count() }} ردیف قیمت</span>
                </div>
                <button type="button" wire:click="openItemForm()" class="btn-kp-primary">
                    <i class="fas fa-plus"></i>
                    <span>افزودن قیمت محصول</span>
                </button>
            </div>

            @if($items->isEmpty())
                <div class="empty-state-kp">
                    <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m-3-4V7m3 4V4m3 4V4m-3 4V4m3 4V4m3 4V4m-3 4V4m3 4V4m-6 9v-2m3 2v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m-3-4V7m3 4V4m3 4V4m-3 4V4m3 4V4m3 4V4m3 4V4m3 4V4m-6 9v-2"></path>
                    </svg>
                    <h3>هیچ قیمتی برای این فهرست ثبت نشده است</h3>
                    <p>قیمت محصولات را برای این فهرست تعریف کنید.</p>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                        <tr>
                            <th class="kp-col-id">#</th>
                            <th>محصول</th>
                            <th style="width: 160px;">مبلغ</th>
                            <th style="width: 130px;">از تاریخ</th>
                            <th style="width: 130px;">تا تاریخ</th>
                            <th class="kp-col-actions">عملیات</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td class="kp-cell-id">{{ $item->id }}</td>
                                <td class="kp-cell-title">{{ $item->product->name ?? 'حذف شده' }}</td>
                                <td class="kp-cell-num">{{ number_format($item->amount, 2) }} <small>تومان</small></td>
                                <td class="kp-cell-muted">{{ \Morilog\Jalali\Jalalian::fromDateTime($item->effective_from)->format('Y/m/d') }}</td>
                                <td class="kp-cell-muted">{{ $item->effective_to ? \Morilog\Jalali\Jalalian::fromDateTime($item->effective_to)->format('Y/m/d') : 'دائم' }}</td>
                                <td>
                                    <div class="kp-row-actions">
                                        <button type="button" wire:click="openItemForm({{ $item->id }})"
                                                class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <button type="button" onclick="return confirm('آیا از حذف این رکورد قیمت مطمئن هستید؟')" wire:click="deleteItem({{ $item->id }})"
                                                class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
</div>

@if($listFormOpen || $itemFormOpen)
<div class="kp-modal-overlay" wire:click.self="{{ $showItems ? 'closeItemForm' : 'closeListForm' }}">
    <div class="kp-modal">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">
                @if($showItems)
                    {{ $editingItemId ? 'ویرایش قیمت محصول' : 'افزودن قیمت محصول' }}
                @else
                    {{ $editingList ? 'ویرایش فهرست قیمت' : 'افزودن فهرست قیمت جدید' }}
                @endif
            </h5>
            <button type="button" wire:click="{{ $showItems ? 'closeItemForm' : 'closeListForm' }}" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        @if(!$showItems)
            <form wire:submit.prevent="saveList" class="space-y-4 p-5">
                <div>
                    <label class="form-label">نام فهرست قیمت <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="listName" placeholder="قیمت‌های پایه ۱۴۰۵"
                           class="input-kp @error('listName') field-error @enderror">
                    @error('listName') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">نامک <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="listSlug" placeholder="base-prices-1405"
                           class="input-kp @error('listSlug') field-error @enderror">
                    @error('listSlug') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">توضیحات</label>
                    <textarea wire:model="listDescription" rows="3" class="input-kp kp-textarea"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="listIsDefault" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                            فهرست پیش‌فرض
                        </label>
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="listIsActive" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900" checked>
                            فعال
                        </label>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeListForm" class="btn-kp-ghost">انصراف</button>
                    <button type="submit" class="btn-kp-primary">ذخیره</button>
                </div>
            </form>
        @else
            <form wire:submit.prevent="saveItem" class="space-y-4 p-5">
                <div>
                    <label class="form-label">محصول <span class="text-red-500">*</span></label>
                    <select wire:model="productId" class="input-kp select-kp">
                        <option value="">انتخاب محصول</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">مبلغ <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input type="number" wire:model="priceAmount" min="0" step="0.01"
                               class="input-kp pl-10 pr-32">
                        <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-kp-text-500 text-xs">تومان</span>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">از تاریخ</label>
                        <input type="date" wire:model="effectiveFrom" class="input-kp">
                    </div>
                    <div>
                        <label class="form-label">تا تاریخ (خالی = دائم)</label>
                        <input type="date" wire:model="effectiveTo" class="input-kp">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeItemForm" class="btn-kp-ghost">انصراف</button>
                    <button type="submit" class="btn-kp-primary">ذخیره قیمت</button>
                </div>
            </form>
        @endif
    </div>
</div>
@endif
</div>
