@section('title', 'فهرست سفارش‌ها' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">سفارش‌ها</h4>
                <p class="kp-page-subtitle">مدیریت سرفصل سفارش‌ها: وضعیت، پرداخت، تکمیل و قیمت‌گذاری</p>
            </div>
            <button type="button" wire:click="openForm()" class="btn-kp-primary">
                <i class="fas fa-plus"></i>
                <span>سفارش جدید</span>
            </button>
        </div>

        <div class="p-4">
            @if(session()->has('success'))
                <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
            @endif
            @if(session()->has('error'))
                <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 gap-3 md:grid-cols-6 border-b border-slate-100 pb-4 mb-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                    <input type="text" wire:model.live.debounce.400ms="search"
                           placeholder="شماره سفارش، نام مشتری..."
                           class="w-full input-kp">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت سفارش</label>
                    <select wire:model="statusFilter" class="w-full input-kp select-kp">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت پرداخت</label>
                    <select wire:model="paymentStatusFilter" class="w-full input-kp select-kp">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach($paymentStatuses as $value => $label)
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
                    <button type="button" wire:click="loadOrders" class="w-full input-kp btn-kp-ghost">بازخوانی</button>
                </div>
                <div></div>
            </div>

<div class="overflow-x-auto">
                <livewire:admin.crm.orders-table :filters="$filters" />
            </div>
        </div>
    </div>

    @if($showForm)
    <div class="kp-modal-overlay" wire:click.self="closeForm">
        <div class="kp-modal" style="max-width: 720px;">
            <div class="kp-modal-header">
                <h5 class="kp-modal-title">ایجاد سفارش جدید</h5>
                <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
            </div>

            <form wire:submit.prevent="save" class="p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">مشتری <span class="text-red-500">*</span></label>
                        <select wire:model="customer_id" class="input-kp select-kp @error('customer_id') field-error @enderror">
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->full_name }}</option>
                            @endforeach
                        </select>
                        @error('customer_id') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">شماره سفارش <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="order_number" class="input-kp @error('order_number') field-error @enderror">
                        @error('order_number') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label class="form-label">مبلغ موقت</label>
                        <input type="number" wire:model="subtotal" min="0" step="0.01" class="input-kp text-right">
                    </div>
                    <div>
                        <label class="form-label">تخفیف</label>
                        <input type="number" wire:model="discount_amount" min="0" step="0.01" class="input-kp text-right">
                    </div>
                    <div>
                        <label class="form-label">مالیات</label>
                        <input type="number" wire:model="tax_amount" min="0" step="0.01" class="input-kp text-right">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label class="form-label">وضعیت سفارش <span class="text-red-500">*</span></label>
                        <select wire:model="status" class="input-kp select-kp">
                            @foreach(\Packages\Sales\Models\Order::STATUSES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">وضعیت پرداخت <span class="text-red-500">*</span></label>
                        <select wire:model="payment_status" class="input-kp select-kp">
                            @foreach(\Packages\Sales\Models\Order::PAYMENT_STATUSES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">وضعیت تکمیل <span class="text-red-500">*</span></label>
                        <select wire:model="fulfillment_status" class="input-kp select-kp">
                            <option value="pending">در انتظار</option>
                            <option value="processing">در حال پردازش</option>
                            <option value="completed">تکمیل شده</option>
                            <option value="cancelled">لغو شده</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">یادداشت‌های داخلی</label>
                    <textarea wire:model="internal_notes" rows="2" class="input-kp"></textarea>
                </div>

                <div class="flex items-end justify-end gap-2 pt-4 border-t border-slate-100">
                    <button type="button" wire:click="closeForm" class="btn-kp-ghost">انصراف</button>
                    <button type="submit" class="btn-kp-primary">ذخیره سفارش</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
