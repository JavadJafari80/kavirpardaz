<div>
    <div class="kpa-m-head">
        <div>
            <h1>مذاکره‌ها</h1>
            <p class="kpa-m-lead">هر مذاکره می‌تواند چند شرکت و چند سفارش داشته باشد.</p>
        </div>
        <div class="kpa-m-head__actions">
            <a href="{{ route('marketer.orders.create') }}" class="kpa-m-btn kpa-m-btn--ghost">ثبت سفارش</a>
            <button type="button" class="kpa-m-btn" wire:click="openCreateForm">ثبت مذاکره جدید</button>
        </div>
    </div>

    <div class="kpa-m-card" style="margin-bottom:1rem">
        <div class="kpa-m-filters">
            <input type="search" wire:model.live.debounce.400ms="q" placeholder="جستجو مشتری، موبایل، شرکت…" aria-label="جستجو">
            <select wire:model.live="negotiation" aria-label="وضعیت مذاکره">
                <option value="">همه وضعیت‌های مذاکره</option>
                @foreach ($negotiationStatuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="kpa-m-card kpa-m-card--table">
        <livewire:marketer.tables.negotiations-table :filters="$filters" :key="'neg-'.md5($filters['search'].'|'.$filters['negotiation'])" />
    </div>

    @if ($showForm)
        <div class="kp-modal-overlay" wire:click.self="closeForm">
            <div class="kp-modal" style="max-width:860px;">
                <div class="kp-modal-header">
                    <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش مذاکره' : 'ثبت مذاکره جدید' }}</h5>
                    <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <form wire:submit="save">
                    <div class="kp-modal-body" style="max-height:70vh;overflow:auto">
                        <h3 style="margin:0 0 .75rem;font-size:1rem">اطلاعات مشتری</h3>
                        <div class="kpa-m-form kpa-m-form-grid">
                            <label>نام <input type="text" wire:model="first_name"></label>
                            <label>نام خانوادگی <input type="text" wire:model="last_name"></label>
                            @error('first_name') <span style="grid-column:1/-1;color:#b71c1c;font-size:.8rem">{{ $message }}</span> @enderror
                            <label>موبایل <input type="tel" wire:model="mobile" dir="ltr"></label>
                            <label>کد ملی <input type="text" wire:model="national_id" dir="ltr" @disabled($editingId)></label>
                            <label style="grid-column:1/-1">آدرس <textarea wire:model="address" rows="2"></textarea></label>
                        </div>

                        <h3 style="margin:0 0 .75rem;font-size:1rem">اطلاعات مذاکره</h3>
                        <div class="kpa-m-form kpa-m-form-grid">
                            <label>
                                وضعیت
                                <select wire:model="status">
                                    @foreach ($negotiationStatuses as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>احتمال خرید (٪) <input type="number" min="0" max="100" wire:model="purchase_probability"></label>
                            <label>مبلغ احتمالی <input type="number" min="0" wire:model="estimated_amount" dir="ltr"></label>
                            <label>تاریخ مذاکره <input type="date" wire:model="negotiation_date"></label>
                            <label style="grid-column:1/-1">توضیحات <textarea wire:model="notes" rows="3"></textarea></label>
                        </div>

                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;gap:.5rem;flex-wrap:wrap">
                            <h3 style="margin:0;font-size:1rem">شرکت‌های مذاکره</h3>
                            <button type="button" class="kpa-m-btn kpa-m-btn--ghost" wire:click="addCompanyRow">افزودن شرکت</button>
                        </div>
                        @error('companies') <p style="color:#b71c1c;font-size:.85rem">{{ $message }}</p> @enderror

                        @if ($reusableCompanies->isNotEmpty())
                            <div class="kpa-m-card" style="margin-bottom:1rem;padding:.85rem">
                                <label style="display:block;font-size:.85rem;margin-bottom:.5rem">انتخاب شرکت‌های قبلی</label>
                                <div style="display:grid;gap:.35rem;max-height:140px;overflow:auto">
                                    @foreach ($reusableCompanies as $company)
                                        <label style="display:flex;gap:.5rem;align-items:center;font-size:.85rem">
                                            <input type="checkbox" value="{{ $company->id }}" wire:model="selectedExistingCompanyIds">
                                            <span>{{ $company->name }} @if($company->company_national_id)<small dir="ltr">({{ $company->maskedNationalId() }})</small>@endif</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @foreach ($companies as $index => $company)
                            <div class="kpa-m-card" style="margin-bottom:.75rem;padding:.85rem" wire:key="company-row-{{ $index }}">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
                                    <strong style="font-size:.9rem">شرکت جدید #{{ $index + 1 }}</strong>
                                    <button type="button" class="kpa-m-btn kpa-m-btn--ghost" wire:click="removeCompanyRow({{ $index }})">حذف</button>
                                </div>
                                <div class="kpa-m-form kpa-m-form-grid">
                                    <label style="grid-column:1/-1">نام شرکت <input type="text" wire:model="companies.{{ $index }}.name"></label>
                                    <label>شناسه ملی <input type="text" wire:model="companies.{{ $index }}.company_national_id" dir="ltr"></label>
                                    <label>کد ثبت <input type="text" wire:model="companies.{{ $index }}.registration_code"></label>
                                    <label>کد اقتصادی <input type="text" wire:model="companies.{{ $index }}.economic_code" dir="ltr"></label>
                                    <label>کد پستی <input type="text" wire:model="companies.{{ $index }}.postal_code" dir="ltr"></label>
                                    <label style="grid-column:1/-1">آدرس <textarea wire:model="companies.{{ $index }}.address" rows="2"></textarea></label>
                                    <label>تلفن شرکت <input type="text" wire:model="companies.{{ $index }}.phone" dir="ltr"></label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="kp-modal-footer" style="display:flex;gap:.5rem;justify-content:flex-end;padding:1rem 1.25rem;border-top:1px solid #e8eeea">
                        <button type="button" class="kpa-m-btn kpa-m-btn--ghost" wire:click="closeForm">انصراف</button>
                        <button type="submit" class="kpa-m-btn" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="save">{{ $editingId ? 'ذخیره تغییرات' : 'ثبت مذاکره' }}</span>
                            <span wire:loading wire:target="save">در حال ذخیره…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
