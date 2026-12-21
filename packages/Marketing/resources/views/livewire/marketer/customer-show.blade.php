<div>
    <div class="kpa-m-head">
        <div>
            <h1>{{ $negotiation->customer?->full_name }}</h1>
            <p class="kpa-m-lead">جزئیات مذاکره #{{ $negotiation->id }}</p>
        </div>
        <div class="kpa-m-head__actions">
            @php $existingOrder = $negotiation->latestOrder(); @endphp
            @if (! $existingOrder)
                <a href="{{ route('marketer.orders.create', ['negotiation' => $negotiation->id]) }}" class="kpa-m-btn">ثبت سفارش</a>
            @elseif ($existingOrder->canMarketerModify())
                <a href="{{ route('marketer.orders.edit', $existingOrder) }}" class="kpa-m-btn">ادامه سفارش</a>
            @endif
            <a href="{{ route('marketer.customers') }}" class="kpa-m-btn kpa-m-btn--ghost">بازگشت به مذاکره‌ها</a>
        </div>
    </div>

    @if ($lockError !== '')
        <div class="kpa-marketer-alert is-error" role="alert">{{ $lockError }}</div>
    @endif

    <div class="kpa-m-grid">
        <div class="kpa-m-card">
            <strong dir="ltr" style="display:block">{{ $negotiation->customer?->maskedMobile() ?? '—' }}</strong>
            <span>موبایل مشتری</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong>{{ $negotiationStatuses[$negotiation->status] ?? $negotiation->status }}</strong>
            <span>وضعیت مذاکره</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong>{{ $negotiation->companies->count() }}</strong>
            <span>شرکت‌ها</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong>{{ $orders->count() }}</strong>
            <span>سفارش‌ها</span>
        </div>
    </div>

    <div class="kpa-m-card" style="margin-bottom:1rem">
        <h2 style="margin:0 0 .5rem;font-size:1rem">توضیحات مذاکره</h2>
        <p style="margin:0;line-height:1.8;color:#3d4f48">{{ $negotiation->notes ?: '—' }}</p>
    </div>

    <div class="kpa-m-card" style="margin-bottom:1rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;gap:.5rem;flex-wrap:wrap">
            <h2 style="margin:0;font-size:1rem">شرکت‌های این مذاکره</h2>
            @if ($negotiation->canMarketerEdit())
                <button type="button" class="kpa-m-btn kpa-m-btn--ghost" wire:click="openCompanyForm">افزودن شرکت</button>
            @endif
        </div>
        <table class="kpa-m-table">
            <thead>
                <tr>
                    <th>نام</th>
                    <th>شناسه ملی</th>
                    <th>کد اقتصادی</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($negotiation->companies as $company)
                    <tr>
                        <td data-label="نام">{{ $company->name }}</td>
                        <td data-label="شناسه ملی" dir="ltr">{{ $company->maskedNationalId() ?? '—' }}</td>
                        <td data-label="کد اقتصادی" dir="ltr">{{ $company->economic_code ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">شرکتی ثبت نشده است.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showCompanyForm)
        <div class="kp-modal-overlay" wire:click.self="closeCompanyForm">
            <div class="kp-modal" style="max-width:640px;">
                <div class="kp-modal-header">
                    <h5 class="kp-modal-title">افزودن شرکت</h5>
                    <button type="button" class="kp-modal-close" wire:click="closeCompanyForm"><i class="fas fa-times"></i></button>
                </div>
                <form wire:submit="saveCompany">
                    <div class="kp-modal-body">
                        @if ($reusableCompanies->isNotEmpty())
                            <label style="display:block;margin-bottom:.75rem">
                                انتخاب شرکت قبلی
                                <select wire:model="attachExistingCompanyId" style="width:100%;margin-top:.35rem;border:1px solid #d5e0db;border-radius:.65rem;padding:.65rem">
                                    <option value="">— شرکت جدید —</option>
                                    @foreach ($reusableCompanies as $company)
                                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endif
                        @unless ($attachExistingCompanyId)
                            <div class="kpa-m-form">
                                <label>نام شرکت <input type="text" wire:model="company_name"></label>
                                @error('company_name') <span style="color:#b71c1c;font-size:.8rem">{{ $message }}</span> @enderror
                                <label>شناسه ملی <input type="text" wire:model="company_national_id" dir="ltr"></label>
                                <label>کد ثبت <input type="text" wire:model="registration_code"></label>
                                <label>کد اقتصادی <input type="text" wire:model="economic_code" dir="ltr"></label>
                                <label>کد پستی <input type="text" wire:model="postal_code" dir="ltr"></label>
                                <label>تلفن <input type="text" wire:model="company_phone" dir="ltr"></label>
                                <label>آدرس <textarea wire:model="company_address" rows="2"></textarea></label>
                            </div>
                        @endunless
                    </div>
                    <div class="kp-modal-footer" style="display:flex;gap:.5rem;justify-content:flex-end;padding:1rem">
                        <button type="button" class="kpa-m-btn kpa-m-btn--ghost" wire:click="closeCompanyForm">انصراف</button>
                        <button type="submit" class="kpa-m-btn">ذخیره</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="kpa-m-card" style="margin-bottom:1rem">
        <h2 style="margin:0 0 .75rem;font-size:1rem">فعالیت‌های مذاکره</h2>
        <form wire:submit="recordActivity" class="kpa-m-form" style="margin-bottom:1rem;border-bottom:1px solid #eef2f0;padding-bottom:1rem">
            <label>
                نوع
                <select wire:model="activity_type">
                    @foreach ($activityTypes as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>تاریخ <x-jalali-picker wire:model="activity_date" /></label>
            <label>توضیح <textarea wire:model="activity_description" rows="2"></textarea></label>
            @error('activity_description') <span style="color:#b71c1c;font-size:.8rem">{{ $message }}</span> @enderror
            <button type="submit" class="kpa-m-btn">ثبت فعالیت</button>
        </form>
        <ul style="margin:0;padding:0;list-style:none">
            @forelse ($negotiation->activities as $activity)
                <li style="padding:.65rem 0;border-bottom:1px solid #f0f4f2">
                    <strong>{{ $activityTypes[$activity->type] ?? $activity->type }}</strong>
                    · {{ fa_date($activity->activity_date) }}
                    <div style="font-size:.88rem;color:#5b6b66;margin-top:.25rem">{{ $activity->description }}</div>
                </li>
            @empty
                <li>فعالیتی ثبت نشده است.</li>
            @endforelse
        </ul>
    </div>

    <div class="kpa-m-card">
        <h2 style="margin:0 0 .75rem;font-size:1rem">سفارش‌های این مذاکره</h2>
        <table class="kpa-m-table">
            <thead>
                <tr>
                    <th>شماره</th>
                    <th>شرکت</th>
                    <th>محصول</th>
                    <th>وضعیت</th>
                    <th>مبلغ</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td data-label="شماره">{{ $order->order_number }}</td>
                        <td data-label="شرکت">{{ $order->company?->name ?? '—' }}</td>
                        <td data-label="محصول">{{ $order->product?->name }}</td>
                        <td data-label="وضعیت"><span class="kpa-m-badge">{{ $order->statusLabel() }}</span></td>
                        <td data-label="مبلغ" dir="ltr">{{ number_format((float) $order->final_amount) }}</td>
                        <td data-label="عملیات">
                            <a href="{{ route('marketer.orders.show', $order) }}" class="kpa-m-btn kpa-m-btn--ghost">مشاهده</a>
                            @if ($order->canMarketerModify())
                                <a href="{{ route('marketer.orders.edit', $order) }}" class="kpa-m-btn kpa-m-btn--ghost">ویرایش</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">سفارشی نیست.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
