@section('title', 'تنظیمات قراردادها')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4 md:p-6">
        <div class="kp-page-header mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h4 class="kp-page-title">تنظیمات قراردادها</h4>
                <p class="text-sm text-slate-500 mt-1">مشخصات طرف اول، متن قرارداد عمومی و پیش‌نمایش</p>
            </div>
            @if ($completeness['complete'])
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 text-emerald-700 px-3 py-1 text-xs">اطلاعات شرکت کامل است</span>
            @else
                <span class="inline-flex items-center gap-2 rounded-full bg-amber-50 text-amber-700 px-3 py-1 text-xs">اطلاعات شرکت ناقص است</span>
            @endif
        </div>

        @if (session()->has('success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 text-red-700 px-4 py-3 text-sm">
                <ul class="list-disc pr-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-wrap gap-2 mb-6">
            @foreach ([
                'company' => 'مشخصات شرکت',
                'template' => 'متن قرارداد عمومی',
                'terms' => 'تنظیمات و شرایط',
                'preview' => 'پیش‌نمایش قرارداد',
            ] as $key => $label)
                <button type="button" wire:click="setTab('{{ $key }}')"
                    class="px-4 py-2 rounded-xl text-sm border {{ $activeTab === $key ? 'bg-kp-primary text-white border-kp-primary' : 'bg-white text-slate-600 border-slate-200' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($activeTab === 'company')
            <form wire:submit="saveCompany" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">نام رسمی شرکت</label>
                    <input type="text" wire:model="company_name" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
                    @error('company_name') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="text-sm text-slate-600">شماره ثبت</label>
                    <input type="text" wire:model="registration_number" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
                    @error('registration_number') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="text-sm text-slate-600">شناسه ملی</label>
                    <input type="text" wire:model="national_id" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 text-sm" dir="ltr">
                    @error('national_id') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="text-sm text-slate-600">نام نماینده قانونی</label>
                    <input type="text" wire:model="representative_name" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
                    @error('representative_name') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="text-sm text-slate-600">سمت نماینده قانونی</label>
                    <input type="text" wire:model="representative_title" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
                    @error('representative_title') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="text-sm text-slate-600">شماره تماس شرکت</label>
                    <input type="text" wire:model="phone" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 text-sm" dir="ltr">
                    @error('phone') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="text-sm text-slate-600">نشانی رسمی شرکت</label>
                    <textarea wire:model="address" rows="3" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 text-sm"></textarea>
                    @error('address') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>

                @if (! $completeness['complete'])
                    <div class="md:col-span-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
                        فیلدهای ناقص: {{ implode('، ', $completeness['missing']) }}
                    </div>
                @endif

                <div class="md:col-span-2">
                    <button type="submit" class="btn-kp-primary" wire:loading.attr="disabled">ذخیره مشخصات شرکت</button>
                </div>
            </form>
        @endif

        @if ($activeTab === 'template')
            <form wire:submit="publishTemplate" class="space-y-4">
                <div class="text-xs text-slate-500">
                    نسخه فعال:
                    {{ $activeTemplate?->version ?? '—' }}
                    @if ($activeTemplate?->published_at)
                        ({{ $activeTemplate->published_at->format('Y/m/d H:i') }})
                    @endif
                </div>
                <div>
                    <label class="text-sm text-slate-600">عنوان</label>
                    <input type="text" wire:model="template_title" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm text-slate-600">متن HTML قرارداد عمومی (بدون درصد/مبلغ پورسانت)</label>
                    <textarea wire:model="template_body" rows="18" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono" dir="rtl"></textarea>
                    @error('body_html') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <p class="text-xs text-slate-500">Placeholderها: @{{company_name}}، @{{marketer_full_name}}، @{{iban}} و ...</p>
                <button type="submit" class="btn-kp-primary">انتشار نسخه جدید</button>
            </form>
        @endif

        @if ($activeTab === 'terms')
            <form wire:submit="saveCompany" class="space-y-4">
                <div>
                    <label class="text-sm text-slate-600">شرایط تسویه و پرداخت (پیوست قرارداد نهایی)</label>
                    <textarea wire:model="settlement_terms" rows="8" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 text-sm"></textarea>
                </div>
                <button type="submit" class="btn-kp-primary">ذخیره شرایط</button>
            </form>
        @endif

        @if ($activeTab === 'preview')
            <div class="mb-3">
                <button type="button" class="btn-kp-ghost btn-sm" wire:click="refreshPreview">بروزرسانی پیش‌نمایش</button>
            </div>
            <div class="prose prose-sm max-w-none border border-slate-100 rounded-2xl p-4 bg-slate-50 overflow-x-auto">
                {!! $previewHtml !!}
            </div>
        @endif
    </div>
</div>
