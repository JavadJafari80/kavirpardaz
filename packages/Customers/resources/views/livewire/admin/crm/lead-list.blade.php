@section('title', 'فهرست لیدها' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">لیدها</h4>
                <p class="kp-page-subtitle">مدیریت سرنخ‌های فروش، پیگیری و تبدیل به مشتری یا پیشنهاد قیمت</p>
            </div>
            <button type="button" wire:click="openForm()" class="btn-kp-primary">
                <i class="fas fa-plus"></i>
                <span>لید جدید</span>
            </button>
        </div>

        <div class="p-4">
            @if(session()->has('success'))
                <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
            @endif
            @if(session()->has('error'))
                <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 gap-3 md:grid-cols-7 border-b border-slate-100 pb-4 mb-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                    <input type="text" wire:model.live.debounce.400ms="search"
                           placeholder="نام، شرکت، موبایل، علاقه..."
                           class="w-full input-kp">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">منبع</label>
                    <select wire:model.live="sourceFilter" class="w-full input-kp select-kp">
                        <option value="">همه منابع</option>
                        @foreach($sources as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت</label>
                    <select wire:model.live="statusFilter" class="w-full input-kp select-kp">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">اولویت</label>
                    <select wire:model.live="priorityFilter" class="w-full input-kp select-kp">
                        <option value="">همه اولویت‌ها</option>
                        @foreach($priorities as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">محصول</label>
                    <select wire:model.live="productFilter" class="w-full input-kp select-kp">
                        <option value="">همه محصولات</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">نماینده فروش</label>
                    <select wire:model.live="assignedFilter" class="w-full input-kp select-kp">
                        <option value="">همه نمایندگان</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="button" wire:click="loadLeads" class="w-full input-kp btn-kp-ghost">بازخوانی</button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <livewire:admin.crm.leads-table :filters="$filters" />
            </div>
        </div>
    </div>

    @if($showForm)
    <div class="kp-modal-overlay" wire:click.self="closeForm">
        <div class="kp-modal" style="max-width: 760px;">
            <div class="kp-modal-header">
                <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش لید' : 'افزودن لید جدید' }}</h5>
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
                        <input type="text" wire:model="company_name"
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
                        <label class="form-label">کد ملی / شناسه</label>
                        <input type="text" wire:model="national_id"
                               class="input-kp @error('national_id') field-error @enderror">
                        @error('national_id') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">منبع <span class="text-red-500">*</span></label>
                        <select wire:model="source" class="input-kp select-kp">
                            @foreach($sources as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('source') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label class="form-label">وضعیت <span class="text-red-500">*</span></label>
                        <select wire:model="status" class="input-kp select-kp">
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">اولویت <span class="text-red-500">*</span></label>
                        <select wire:model="priority" class="input-kp select-kp">
                            @foreach($priorities as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('priority') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">نماینده فروش</label>
                        <select wire:model="assigned_user_id" class="input-kp select-kp">
                            <option value="">بدون نماینده</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                        @error('assigned_user_id') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">محصول مورد نظر</label>
                        <select wire:model="product_id" class="input-kp select-kp">
                            <option value="">بدون محصول</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>
                        @error('product_id') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">خدمت مورد علاقه</label>
                        <input type="text" wire:model="interested_service"
                               class="input-kp @error('interested_service') field-error @enderror">
                        @error('interested_service') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="form-label">ارزش برآوردی (تومان)</label>
                        <input type="number" min="0" step="0.01" wire:model="estimated_value"
                               class="input-kp @error('estimated_value') field-error @enderror">
                        @error('estimated_value') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">تاریخ پیگیری</label>
                        <input type="date" wire:model="follow_up_date"
                               class="input-kp @error('follow_up_date') field-error @enderror">
                        @error('follow_up_date') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">یادداشت‌های داخلی</label>
                    <textarea wire:model="internal_notes" rows="2" class="input-kp"></textarea>
                    @error('internal_notes') <p class="error-text">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-end justify-end gap-2 pt-4 border-t border-slate-100">
                    <button type="button" wire:click="closeForm" class="btn-kp-ghost">انصراف</button>
                    <button type="submit" class="btn-kp-primary">ذخیره لید</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @if($showConvert)
    <div class="kp-modal-overlay" wire:click.self="closeConvert">
        <div class="kp-modal" style="max-width: 460px;">
            <div class="kp-modal-header">
                <h5 class="kp-modal-title">تبدیل لید</h5>
                <button type="button" wire:click="closeConvert" class="kp-modal-close"><i class="fas fa-times"></i></button>
            </div>

            <form wire:submit.prevent="convert" class="p-5">
                <p class="mb-4 text-sm text-kp-text-600">این لید را به کدام مورد تبدیل می‌کنید؟</p>

                <div class="space-y-2 mb-4">
                    <label class="flex items-center gap-2 rounded-xl border border-slate-200 p-3 cursor-pointer">
                        <input type="radio" wire:model="convertType" value="{{ \Packages\Customers\Models\Lead::CONVERSION_CUSTOMER }}">
                        <span class="text-sm">تبدیل به مشتری</span>
                    </label>
                    <label class="flex items-center gap-2 rounded-xl border border-slate-200 p-3 cursor-pointer">
                        <input type="radio" wire:model="convertType" value="{{ \Packages\Customers\Models\Lead::CONVERSION_QUOTE }}">
                        <span class="text-sm">تبدیل به پیشنهاد قیمت</span>
                    </label>
                </div>

                <div class="flex items-end justify-end gap-2 pt-4 border-t border-slate-100">
                    <button type="button" wire:click="closeConvert" class="btn-kp-ghost">انصراف</button>
                    <button type="submit" class="btn-kp-primary">تبدیل</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
