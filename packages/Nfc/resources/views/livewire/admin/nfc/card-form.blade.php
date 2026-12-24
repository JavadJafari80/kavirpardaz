@section('title', ($cardId ? 'ویرایش کارت' : 'ایجاد کارت جدید').' | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

@php
    $colorLabels = [
        'primary_color' => 'رنگ اصلی',
        'secondary_color' => 'رنگ ثانویه',
        'gradient_start' => 'شروع گرادیان',
        'gradient_end' => 'پایان گرادیان',
        'text_color' => 'رنگ متن',
        'muted_text_color' => 'متن کم‌رنگ',
        'page_background' => 'پس‌زمینه صفحه',
        'button_color' => 'رنگ دکمه',
        'icon_color' => 'رنگ آیکون',
        'border_color' => 'رنگ حاشیه',
        'surface_color' => 'رنگ سطح',
    ];
@endphp

<div class="kp-store-root">
    @include('livewire.admin.nfc.partials.page-head', ['crumb' => $cardId ? 'ویرایش کارت' : 'ایجاد کارت جدید'])

    <div class="kp-panel" style="margin-bottom:14px;">
        <div class="kp-page-header" style="border-bottom:none;">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-id-card"></i> کارت‌های هوشمند NFC</div>
                <h4 class="kp-page-title">{{ $cardId ? 'ویرایش کارت' : 'ایجاد کارت جدید' }}</h4>
                <p class="kp-page-subtitle">مشخصات دارنده، ظاهر کارت، دکمه‌ها، پرداخت و پیامک</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                @if ($publicUrl)
                    <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn-kp-ghost btn-kp-sm">
                        <i class="fas fa-external-link-alt"></i> مشاهده کارت
                    </a>
                @endif
                <a href="{{ route('nfc.admin.cards') }}" class="btn-kp-ghost btn-kp-sm">بازگشت</a>
            </div>
        </div>
    </div>

    <div class="kp-nfc-form-layout">
        <form wire:submit="save" class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4">
                @include('livewire.admin.nfc.partials.flash')
                <h5 class="kp-panel__title mb-3"><i class="fas fa-user"></i> مشخصات کارت</h5>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ([
                        'admin_title' => 'عنوان کارت', 'slug' => 'اسلاگ لینک', 'first_name' => 'نام', 'last_name' => 'نام خانوادگی',
                        'display_name' => 'نام نمایشی', 'job_title' => 'سمت', 'company_name' => 'شرکت', 'mobile' => 'موبایل',
                        'phone' => 'تلفن', 'extension' => 'داخلی', 'email' => 'ایمیل', 'owner_mobile' => 'موبایل دارنده',
                        'website' => 'وب‌سایت', 'whatsapp' => 'واتساپ', 'telegram' => 'تلگرام', 'instagram' => 'اینستاگرام',
                        'bale' => 'بله', 'eitaa' => 'ایتا',
                        'location_url' => 'لینک لوکیشن', 'latitude' => 'عرض جغرافیایی', 'longitude' => 'طول جغرافیایی',
                    ] as $field => $label)
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">{{ $label }}</label>
                            <input class="w-full input-kp" wire:model.live="{{ $field }}">
                            @error($field)<div class="text-danger text-xs mt-1">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">آدرس</label>
                        <input class="w-full input-kp" wire:model.live="address">
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">توضیح کوتاه</label>
                        <textarea class="w-full input-kp" rows="2" wire:model.live="short_bio"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">اطلاعات تکمیلی</label>
                        <textarea class="w-full input-kp" rows="2" wire:model.live="extra_info"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">توضیحات داخلی</label>
                        <textarea class="w-full input-kp" rows="2" wire:model.live="internal_notes"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">کاربر متصل</label>
                        <select class="w-full input-kp select-kp" wire:model="user_id">
                            <option value="">بدون اتصال</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">{{ trim($user->name.' '.$user->last_name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">انقضا</label>
                        <x-jalali-picker class="w-full input-kp" wire:model="expires_at" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">قالب</label>
                        <select class="w-full input-kp select-kp" wire:model.live="template_slug">
                            @foreach ($templates as $template)
                                <option value="{{ $template->slug }}">{{ $template->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-4 pb-2">
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600">
                            <input type="checkbox" wire:model="is_active" class="rounded border-slate-300"> فعال
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600">
                            <input type="checkbox" wire:model.live="payment_enabled" class="rounded border-slate-300"> پرداخت آنلاین
                        </label>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">تصویر پروفایل</label>
                        <input type="file" class="w-full input-kp" wire:model="profile_image">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">لوگو</label>
                        <input type="file" class="w-full input-kp" wire:model="logo">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">پس‌زمینه</label>
                        <input type="file" class="w-full input-kp" wire:model="background_upload">
                    </div>
                </div>

                <h5 class="kp-panel__title mt-4 mb-3"><i class="fas fa-palette"></i> ظاهر کارت</h5>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                    @foreach ($colorLabels as $color => $label)
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">{{ $label }}</label>
                            <input type="color" class="w-full input-kp" wire:model.live="{{ $color }}">
                        </div>
                    @endforeach
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">زاویه</label>
                        <input type="number" class="w-full input-kp" wire:model.live="gradient_angle">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">گردی</label>
                        <input type="number" class="w-full input-kp" wire:model.live="corner_radius">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">سایه</label>
                        <input type="number" class="w-full input-kp" wire:model.live="shadow_strength">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">اندازه لوگو</label>
                        <input type="number" class="w-full input-kp" wire:model.live="logo_size">
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach (['show_profile' => 'پروفایل', 'show_phone' => 'تلفن', 'show_company' => 'شرکت', 'show_job_title' => 'سمت', 'show_nfc_badge' => 'NFC', 'show_pattern' => 'الگو'] as $flag => $label)
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600">
                            <input type="checkbox" wire:model.live="{{ $flag }}" class="rounded border-slate-300"> {{ $label }}
                        </label>
                    @endforeach
                </div>
                <button type="button" class="btn-kp-ghost btn-kp-sm mt-3" wire:click="resetDesign">بازنشانی قالب</button>

                <h5 class="kp-panel__title mt-4 mb-3"><i class="fas fa-grip"></i> دکمه‌ها</h5>
                @foreach ($actions as $index => $action)
                    <div class="mb-2 grid grid-cols-1 gap-2 md:grid-cols-12 items-center">
                        <div class="md:col-span-4">
                            <input class="w-full input-kp" wire:model.live="actions.{{ $index }}.label" placeholder="عنوان دکمه">
                        </div>
                        <div class="md:col-span-4">
                            <input class="w-full input-kp" wire:model.live="actions.{{ $index }}.url" placeholder="لینک اختیاری" dir="ltr">
                        </div>
                        <div class="md:col-span-2">
                            <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600">
                                <input type="checkbox" wire:model.live="actions.{{ $index }}.is_enabled" class="rounded border-slate-300"> فعال
                            </label>
                        </div>
                        <div class="md:col-span-2 d-flex gap-1">
                            <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="moveAction({{ $index }}, -1)">بالا</button>
                            <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="moveAction({{ $index }}, 1)">پایین</button>
                        </div>
                    </div>
                @endforeach
                <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="addCustomAction">دکمه سفارشی</button>

                <h5 class="kp-panel__title mt-4 mb-3"><i class="fas fa-credit-card"></i> پرداخت و پیامک</h5>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">نوع مبلغ</label>
                        <select class="w-full input-kp select-kp" wire:model="amount_mode">
                            <option value="custom">مبلغ دلخواه</option>
                            <option value="fixed">مبلغ ثابت</option>
                            <option value="suggested">مبالغ پیشنهادی</option>
                            <option value="admin">مبلغ تعیین‌شده ادمین</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">مبلغ ثابت</label>
                        <input class="w-full input-kp" wire:model="fixed_amount">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">حداقل مبلغ</label>
                        <input class="w-full input-kp" wire:model="min_amount">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">حداکثر مبلغ</label>
                        <input class="w-full input-kp" wire:model="max_amount">
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">مبالغ پیشنهادی با ویرگول</label>
                        <input class="w-full input-kp" wire:model="suggested_amounts">
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap gap-3">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600">
                        <input type="checkbox" wire:model="sms_payer" class="rounded border-slate-300"> پیامک پرداخت‌کننده
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600">
                        <input type="checkbox" wire:model="sms_owner" class="rounded border-slate-300"> پیامک دارنده
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600">
                        <input type="checkbox" wire:model="sms_admin" class="rounded border-slate-300"> پیامک مدیر
                    </label>
                </div>

                @if ($publicUrl)
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="kp-cell-muted mb-1">لینک عمومی کارت</div>
                        <div class="d-flex gap-2 flex-wrap align-items-center">
                            <a href="{{ $publicUrl }}" target="_blank" rel="noopener" dir="ltr">{{ $publicUrl }}</a>
                            <button type="button" class="btn-kp-ghost btn-kp-sm" onclick="navigator.clipboard.writeText(@js($publicUrl))">کپی لینک</button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="d-flex gap-2 flex-wrap p-4 border-top">
                <button class="btn-kp-primary" type="submit">
                    <i class="fas fa-save"></i> ذخیره کارت
                </button>
                <button class="btn-kp-ghost d-md-none" type="button" wire:click="$toggle('showPreview')">پیش‌نمایش</button>
            </div>
        </form>

        <aside class="kp-panel {{ $showPreview ? '' : 'd-none d-md-block' }}">
            <header class="kp-panel__head">
                <div>
                    <div class="kp-panel__title"><i class="fas fa-mobile-screen"></i> پیش‌نمایش زنده</div>
                    <p class="kp-panel__sub">نمای کارت پس از ذخیره روی صفحه عمومی</p>
                </div>
            </header>
            <div class="kp-panel__body">
                <link rel="stylesheet" href="{{ \Packages\Nfc\Services\NfcAssets::cssUrl() }}">
                <div class="nfc-shell preview-shell" style="min-height:auto;background:#071426;color:#f7fafc;">
                    @include('nfc::public.partials.card-face', [
                        'design' => [
                            'gradient_start' => $gradient_start,
                            'gradient_end' => $gradient_end,
                            'gradient_angle' => $gradient_angle,
                            'text_color' => $text_color,
                            'muted_text_color' => $muted_text_color,
                            'corner_radius' => $corner_radius,
                            'shadow_strength' => $shadow_strength,
                            'logo_size' => $logo_size,
                            'logo_position' => $logo_position,
                            'show_pattern' => $show_pattern,
                            'show_company' => $show_company,
                            'show_nfc_badge' => $show_nfc_badge,
                            'show_profile' => $show_profile,
                            'show_job_title' => $show_job_title,
                            'show_phone' => $show_phone,
                        ],
                        'logoUrl' => $logoUrl,
                        'company' => $company_name,
                        'name' => $display_name ?: trim($first_name.' '.$last_name),
                        'job' => $job_title,
                        'phone' => $mobile,
                        'profileUrl' => null,
                    ])
                    <div class="nfc-actions">
                        @foreach ($actions as $action)
                            @if (! empty($action['is_enabled']))
                                <div class="nfc-action"><span>{{ $action['label'] }}</span></div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
