@section('title', 'فهرست مشتریان' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">فهرست مشتریان</h4>
                <p class="kp-page-subtitle">مدیریت ارتباط با مشتری: پروفایل، تاریخچه خرید، پیشنهادها و سفارش‌ها</p>
            </div>
            <button type="button" wire:click="openForm()" class="btn-kp-primary">
                <i class="fas fa-plus"></i>
                <span>مشتری جدید</span>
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
                           placeholder="نام، شرکت، موبایل، ایمیل، کد ملی..."
                           class="w-full input-kp">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">نوع مشتری</label>
                    <select wire:model="typeFilter" class="w-full input-kp select-kp">
                        <option value="">همه نوع‌ها</option>
                        @foreach($types as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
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
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">نمايننده فروش</label>
                    <select wire:model="assignedFilter" class="w-full input-kp select-kp">
                        <option value="">همه نمایندگان</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="button" wire:click="loadCustomers" class="w-full input-kp btn-kp-ghost">بازخوانی</button>
                </div>
                <div></div>
            </div>

<div class="overflow-x-auto">
                <livewire:admin.crm.customers-table :filters="$filters" />
            </div>
        </div>
    </div>

    @if($showForm)
    <div class="kp-modal-overlay" wire:click.self="closeForm">
        <div class="kp-modal" style="max-width: 720px;">
            <div class="kp-modal-header">
                <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش مشتری' : 'افزودن مشتری جدید' }}</h5>
                <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
            </div>

            <form wire:submit.prevent="save" class="p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">نام کامل <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="full_name" placeholder="علی احمدی"
                               class="input-kp @error('full_name') field-error @enderror">
                        @error('full_name') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">نام شرکت</label>
                        <input type="text" wire:model="company_name" placeholder="نام شرکت"
                               class="input-kp @error('company_name') field-error @enderror">
                        @error('company_name') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">شماره همراه</label>
                        <input type="text" wire:model="mobile" placeholder="۰۹۱۲۳۴۵۶۷۸۹"
                               class="input-kp @error('mobile') field-error @enderror">
                        @error('mobile') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">ایمیل</label>
                        <input type="email" wire:model="email" placeholder="ali@example.com"
                               class="input-kp @error('email') field-error @enderror">
                        @error('email') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">کد ملی / شناسه کارiger</label>
                        <input type="text" wire:model="national_id" placeholder="۰۱۲۳۴۵۶۷۸۹"
                               class="input-kp @error('national_id') field-error @enderror">
                        @error('national_id') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">نوع مشتری <span class="text-red-500">*</span></label>
                        <select wire:model="type" class="input-kp select-kp">
                            @foreach(\Packages\Customers\Models\Customer::TYPES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">آدرس</label>
                        <textarea wire:model="address" rows="2" class="input-kp"></textarea>
                    </div>
                    <div>
                        <label class="form-label">نمايننده فروش</label>
                        <select wire:model="assigned_user_id" class="input-kp select-kp">
                            <option value="">بدون نمايننده</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">وضعیت <span class="text-red-500">*</span></label>
                        <select wire:model="status" class="input-kp select-kp">
                            @foreach(\Packages\Customers\Models\Customer::STATUSES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">یادداشت‌های داخلی</label>
                        <textarea wire:model="notes" rows="2" class="input-kp"></textarea>
                    </div>
                </div>

                <div class="flex items-end justify-end gap-2 pt-4 border-t border-slate-100">
                    <button type="button" wire:click="closeForm" class="btn-kp-ghost">انصراف</button>
                    <button type="submit" class="btn-kp-primary">ذخیره مشتری</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
