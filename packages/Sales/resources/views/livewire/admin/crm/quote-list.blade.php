@section('title', 'فهرست پیشنهادهای قیمت' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">پیشنهادهای قیمت</h4>
                <p class="kp-page-subtitle">توليد پیشنهاد قیمت از موتور قیمت‌گذاری، ثبت خرید، و snapshotsغيرقابل تغییر</p>
            </div>
            <button type="button" wire:click="openForm()" class="btn-kp-primary">
                <i class="fas fa-plus"></i>
                <span>پیشنهاد جدید</span>
            </button>
        </div>

        <div class="p-4">
            @if(session()->has('success'))
                <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
            @endif
            @if(session()->has('error'))
                <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 gap-3 md:grid-cols-5 border-b border-slate-100 pb-4 mb-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                    <input type="text" wire:model.live.debounce.400ms="search"
                           placeholder="شماره پیشنهاد، نام مشتری..."
                           class="w-full input-kp">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت</label>
                    <select wire:model="statusFilter" class="w-full input-kp select-kp">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">مشتری</label>
                    <select wire:model="customerFilter" class="w-full input-kp select-kp">
                        <option value="">همه مشتریان</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="button" wire:click="loadQuotes" class="w-full input-kp btn-kp-ghost">بازخوانی</button>
                </div>
                <div></div>
            </div>

<div class="overflow-x-auto">
                <livewire:admin.crm.quotes-table :filters="$filters" />
            </div>
        </div>
    </div>

    @if($showForm)
    <div class="kp-modal-overlay" wire:click.self="closeForm">
        <div class="kp-modal" style="max-width: 920px;">
            <div class="kp-modal-header">
                <h5 class="kp-modal-title">ایجاد پیشنهاد قیمت جدید</h5>
                <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
            </div>

            <form wire:submit.prevent="save" class="p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">مشتری</label>
                        <select wire:model="customer_id" class="input-kp select-kp">
                            <option value="">ثبت دستی (نام، تلفن، ایمیل)</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">وضعیت <span class="text-red-500">*</span></label>
                        <select wire:model="status" class="input-kp select-kp">
                            @foreach(\Packages\Sales\Models\Quote::STATUSES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label class="form-label">نام مشتری</label>
                        <input type="text" wire:model="customer_name" placeholder="نام کامل مشتری"
                               class="input-kp @error('customer_name') field-error @enderror">
                        @error('customer_name') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">تلفن همراه</label>
                        <input type="text" wire:model="customer_phone" placeholder="۰۹۱۲۳۴۵۶۷۸۹"
                               class="input-kp @error('customer_phone') field-error @enderror">
                        @error('customer_phone') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">ایمیل</label>
                        <input type="email" wire:model="customer_email" placeholder="ali@example.com"
                               class="input-kp @error('customer_email') field-error @enderror">
                        @error('customer_email') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4 mb-4">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-sm font-semibold text-kp-text-900">محصولات و خدمات</h5>
                        <span class="text-xs text-kp-text-500">قیمت‌ها از پایگاه داده خوانده میponden (غيرقابل تغییر) خوانده می‌شوند (غيرقابل تغییر)</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">محصول</label>
                            <select wire:model="newItemProductId" class="input-kp select-kp w-full">
                                <option value="">انتخاب محصول</option>
                                @foreach(\Packages\Catalog\Models\Product::active()->orderBy('name')->get() as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} — {{ $product->sku ?? '—' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end">
                            <label class="mb-0 hidden">تعداد</label>
                            <button type="button" wire:click="addItem" class="w-full input-kp btn-kp-primary">افزودن</button>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">تعداد</label>
                            <input type="number" wire:model="newItemQuantity" min="1" value="1"
                                   class="w-full input-kp text-center">
                        </div>
                        <div></div>
                    </div>

                    <div class="overflow-x-auto mb-3">
                        <table class="table-kp text-sm">
                            <thead>
                            <tr>
                                <th>محصول</th>
                                <th style="width: 100px;">تعداد</th>
                                <th style="width: 130px;">مبلغ估计</th>
                                <th style="width: 80px;">عملیات</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($this->items as $productId => $item)
                                <tr>
                                    <td class="text-kp-text-700">{{ $item['product_name'] ?? 'محصول' }}</td>
                                    <td>
                                        <input type="number" wire:model="items.{{ $productId }}.quantity" min="1"
                                               class="w-20 input-kp text-center">
                                    </td>
                                    <td class="text-kp-text-500 text-xs">
                                        @php $price = optional(\Packages\Catalog\Models\Product::find($productId))->base_price ?? 0; @endphp
                                        {{ number_format($price * $item['quantity'], 2) }} تومان تخميري
                                    </td>
                                    <td>
                                        <button type="button" wire:click="removeItem('{{ $productId }}')"
                                                class="text-red-500 hover:text-red-700 text-xs">حذف</button>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if(count($this->items) > 0)
                        <div class="mb-3">
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">کد تخفیف</label>
                            <input type="text" wire:model="discountCode" placeholder="کد تخفیف"
                                   class="w-full input-kp">
                        </div>
                        <div class="mb-3">
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">نرخ مالیات</label>
                            <select wire:model="taxRateId" class="input-kp select-kp w-full">
                                <option value="">بدون مالیات</option>
                                @foreach(\Packages\Catalog\Models\TaxRate::active()->get() as $tax)
                                    <option value="{{ $tax->id }}">{{ $tax->name }} ({{ $tax->rate }}%)</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">تاريخ اعتبار</label>
                        <input type="date" wire:model="valid_until"
                               class="input-kp @error('valid_until') field-error @enderror">
                        @error('valid_until') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">شرایط و ملاحظات</label>
                        <textarea wire:model="terms" rows="2" class="input-kp"></textarea>
                    </div>
                </div>

                <div class="flex items-end justify-end gap-2 pt-4 border-t border-slate-100">
                    <button type="button" wire:click="closeForm" class="btn-kp-ghost">انصراف</button>
                    <button type="submit" class="btn-kp-primary">ایجاد پیشنهاد قیمت</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
