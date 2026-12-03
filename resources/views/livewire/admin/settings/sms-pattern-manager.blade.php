@section('title', 'مدیریت پترن‌های پیامکی | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="premium-settings-wrapper" style="--sms-green:#0f3d2e;--sms-gold:#c9a227;">
    <div class="settings-hero-header">
        <div class="header-text">
            <h2>مدیریت پترن‌های پیامکی</h2>
            <p>کاتالوگ متمرکز قالب‌های SMS.ir — اتصال رویدادهای سیستم به TemplateId تأییدشده</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.settings.index', ['tab' => 'sms']) }}" class="premium-save-btn" style="background:#fff;color:var(--sms-green);border:1px solid #d1d5db;">
                <i class="fas fa-arrow-right"></i>
                <span>بازگشت به تنظیمات پیامک</span>
            </a>
            <a href="{{ route('admin.settings.sms-logs') }}" class="premium-save-btn" style="background:#1f4b3a;">
                <i class="fas fa-clock-rotate-left"></i>
                <span>تاریخچه ارسال</span>
            </a>
            <button type="button" wire:click="openCreate" class="premium-save-btn" style="background:var(--sms-green);">
                <i class="fas fa-plus"></i>
                <span>پترن جدید</span>
            </button>
        </div>
    </div>

    @if ($flashMessage !== '')
        <div class="premium-alert-toast mb-4" style="{{ $flashType === 'error' ? 'background:#fef2f2;color:#b91c1c;border-color:#fecaca;' : 'background:#f0fdf4;color:#15803d;border-color:#bbf7d0;' }}">
            <i class="fas {{ $flashType === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check' }}"></i>
            <span>{{ $flashMessage }}</span>
        </div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
        @foreach ([
            ['label' => 'کل پترن‌ها', 'value' => $stats['total'], 'icon' => 'fa-layer-group', 'tone' => '#0f3d2e'],
            ['label' => 'فعال', 'value' => $stats['active'], 'icon' => 'fa-circle-check', 'tone' => '#15803d'],
            ['label' => 'غیرفعال', 'value' => $stats['inactive'], 'icon' => 'fa-circle-pause', 'tone' => '#64748b'],
            ['label' => 'نیازمند بررسی SMS.ir', 'value' => $stats['needs_review'], 'icon' => 'fa-clock', 'tone' => '#b45309'],
        ] as $card)
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="text-xs text-slate-500 mb-1">{{ $card['label'] }}</div>
                        <div class="text-2xl font-bold" style="color:{{ $card['tone'] }}">{{ number_format($card['value']) }}</div>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-full" style="background:{{ $card['tone'] }}14;color:{{ $card['tone'] }}">
                        <i class="fas {{ $card['icon'] }}"></i>
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="premium-card active mb-4">
        <div class="card-inner-header">
            <h3>فیلتر و جستجو</h3>
            <p>بر اساس عنوان، شناسه، دسته‌بندی و وضعیت تأیید در پنل SMS.ir</p>
        </div>
        <div class="premium-form-grid">
            <div class="input-block">
                <label>جستجو</label>
                <div class="premium-input-box">
                    <i class="fas fa-search field-icon"></i>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="عنوان، slug، event یا TemplateId">
                </div>
            </div>
            <div class="input-block">
                <label>دسته‌بندی</label>
                <div class="premium-input-box">
                    <select wire:model.live="filterCategory" class="premium-select-field w-100">
                        <option value="">همه دسته‌ها</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="input-block">
                <label>وضعیت فعال</label>
                <div class="premium-input-box">
                    <select wire:model.live="filterStatus" class="premium-select-field w-100">
                        <option value="">همه</option>
                        <option value="active">فعال</option>
                        <option value="inactive">غیرفعال</option>
                    </select>
                </div>
            </div>
            <div class="input-block">
                <label>وضعیت SMS.ir</label>
                <div class="premium-input-box">
                    <select wire:model.live="filterApproval" class="premium-select-field w-100">
                        <option value="">همه</option>
                        <option value="draft">پیش‌نویس</option>
                        <option value="pending_review">در انتظار بررسی</option>
                        <option value="approved">تأییدشده</option>
                        <option value="rejected">ردشده</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead style="background:#0f3d2e;color:#fff;">
                <tr>
                    <th class="px-3 py-3 text-right font-medium">عنوان</th>
                    <th class="px-3 py-3 text-right font-medium">دسته</th>
                    <th class="px-3 py-3 text-right font-medium">رویداد</th>
                    <th class="px-3 py-3 text-right font-medium">TemplateId</th>
                    <th class="px-3 py-3 text-right font-medium">وضعیت</th>
                    <th class="px-3 py-3 text-right font-medium">SMS.ir</th>
                    <th class="px-3 py-3 text-right font-medium">آخرین ویرایش</th>
                    <th class="px-3 py-3 text-right font-medium">عملیات</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($patterns as $pattern)
                    <tr class="border-t border-slate-100 hover:bg-slate-50">
                        <td class="px-3 py-3">
                            <div class="font-semibold text-slate-800">{{ $pattern->title }}</div>
                            <div class="text-xs text-slate-400 dir-ltr text-left">{{ $pattern->slug }}</div>
                            @if(in_array($pattern->event_key, $wiredKeys, true))
                                <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-[10px] font-medium" style="background:#fef3c7;color:#92400e;">متصل به سیستم</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-slate-600">{{ $categories[$pattern->category] ?? $pattern->category }}</td>
                        <td class="px-3 py-3"><code class="text-xs" dir="ltr">{{ $pattern->event_key ?: '—' }}</code></td>
                        <td class="px-3 py-3" dir="ltr">{{ $pattern->smsir_template_id ?: '—' }}</td>
                        <td class="px-3 py-3">
                            @if ($pattern->is_active)
                                <span class="rounded-full px-2 py-1 text-xs font-medium" style="background:#dcfce7;color:#166534;">فعال</span>
                            @else
                                <span class="rounded-full px-2 py-1 text-xs font-medium" style="background:#f1f5f9;color:#475569;">غیرفعال</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-medium"
                                  style="@if($pattern->approval_status==='approved') background:#dcfce7;color:#166534;
                                         @elseif($pattern->approval_status==='rejected') background:#fee2e2;color:#991b1b;
                                         @elseif($pattern->approval_status==='pending_review') background:#ffedd5;color:#9a3412;
                                         @else background:#e2e8f0;color:#334155; @endif">
                                {{ $pattern->approvalLabel() }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-slate-500 text-xs">{{ $pattern->updated_at?->format('Y/m/d H:i') }}</td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap gap-1">
                                <button type="button" wire:click="openDetail({{ $pattern->id }})" class="rounded border px-2 py-1 text-xs" title="جزئیات"><i class="fas fa-eye"></i></button>
                                <button type="button" wire:click="openEdit({{ $pattern->id }})" class="rounded border px-2 py-1 text-xs" title="ویرایش"><i class="fas fa-pen"></i></button>
                                <button type="button" wire:click="toggleActive({{ $pattern->id }})" class="rounded border px-2 py-1 text-xs" title="فعال/غیرفعال"><i class="fas fa-power-off"></i></button>
                                <button type="button" wire:click="openTest({{ $pattern->id }})" class="rounded border px-2 py-1 text-xs" title="ارسال آزمایشی"><i class="fas fa-paper-plane"></i></button>
                                @unless($pattern->is_system)
                                    <button type="button" wire:click="delete({{ $pattern->id }})" wire:confirm="حذف این پترن؟" class="rounded border border-red-200 px-2 py-1 text-xs text-red-600" title="حذف"><i class="fas fa-trash"></i></button>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-3 py-8 text-center text-slate-500">پترنی یافت نشد. seeder را اجرا کنید یا پترن جدید بسازید.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 p-3">{{ $patterns->links() }}</div>
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-4" wire:click.self="closeModals">
            <div class="w-full max-w-3xl rounded-xl bg-white shadow-xl my-8">
                <div class="flex items-center justify-between border-b px-5 py-4" style="background:#0f3d2e;color:#fff;border-radius:0.75rem 0.75rem 0 0;">
                    <h3 class="text-base font-semibold">{{ $editingId ? 'ویرایش پترن' : 'ایجاد پترن جدید' }}</h3>
                    <button type="button" wire:click="closeModals" class="text-white/80 hover:text-white"><i class="fas fa-times"></i></button>
                </div>
                <form wire:submit.prevent="save" class="p-5 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">عنوان فارسی *</label>
                            <input type="text" wire:model="title" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                            @error('title') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">شناسه یکتا (slug) *</label>
                            <input type="text" wire:model="slug" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm" dir="ltr">
                            @error('slug') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">دسته‌بندی *</label>
                            <select wire:model="category" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                @foreach ($categories as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">رویداد سیستم (event_key)</label>
                            <input type="text" wire:model="event_key" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm" dir="ltr" placeholder="auth.phone_change_otp">
                            @error('event_key') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">کد پترن SMS.ir (TemplateId)</label>
                            <input type="number" wire:model="smsir_template_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm" dir="ltr" placeholder="از پنل sms.ir">
                            @error('smsir_template_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">حالت ارسال</label>
                            <select wire:model="delivery_mode" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                <option value="verify">Verify (قالب خدماتی)</option>
                                <option value="bulk">Bulk (متن آزاد / لینک)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">وضعیت تأیید در SMS.ir</label>
                            <select wire:model="approval_status" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                <option value="draft">پیش‌نویس</option>
                                <option value="pending_review">در انتظار بررسی</option>
                                <option value="approved">تأییدشده</option>
                                <option value="rejected">ردشده</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2 pt-6">
                            <input type="checkbox" wire:model="is_active" id="pat_active" class="rounded border-slate-300">
                            <label for="pat_active" class="text-sm text-slate-700">پترن فعال باشد</label>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">توضیحات و کاربرد</label>
                        <textarea wire:model="description" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">متن نمونه پترن</label>
                        <textarea wire:model="sample_text" rows="4" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm" placeholder="کد تأیید: #CODE#"></textarea>
                        <p class="mt-1 text-[11px] text-slate-400">جایگاه متغیرها را با #NAME# مشخص کنید. برای Verify نام متغیر باید با پنل SMS.ir یکی باشد.</p>
                    </div>
                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label class="text-xs text-slate-500">متغیرها</label>
                            <button type="button" wire:click="addVariableRow" class="text-xs text-emerald-700">+ افزودن متغیر</button>
                        </div>
                        <div class="space-y-2">
                            @foreach ($variables as $i => $row)
                                <div class="grid grid-cols-12 gap-2">
                                    <input type="text" wire:model="variables.{{ $i }}.name" placeholder="NAME" class="col-span-3 rounded border px-2 py-1.5 text-xs" dir="ltr">
                                    <input type="text" wire:model="variables.{{ $i }}.label" placeholder="برچسب فارسی" class="col-span-4 rounded border px-2 py-1.5 text-xs">
                                    <input type="text" wire:model="variables.{{ $i }}.example" placeholder="نمونه" class="col-span-4 rounded border px-2 py-1.5 text-xs">
                                    <button type="button" wire:click="removeVariableRow({{ $i }})" class="col-span-1 text-red-500 text-xs"><i class="fas fa-times"></i></button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t pt-4">
                        <button type="button" wire:click="closeModals" class="rounded-lg border px-4 py-2 text-sm">انصراف</button>
                        <button type="submit" class="rounded-lg px-4 py-2 text-sm text-white" style="background:var(--sms-green);">ذخیره</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showDetail && $detail)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-4" wire:click.self="closeModals">
            <div class="w-full max-w-2xl rounded-xl bg-white shadow-xl my-8 p-5">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-800">{{ $detail->title }}</h3>
                        <p class="text-sm text-slate-500">{{ $detail->description }}</p>
                    </div>
                    <button type="button" wire:click="closeModals"><i class="fas fa-times text-slate-400"></i></button>
                </div>
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm mb-4">
                    <div><dt class="text-xs text-slate-400">event_key</dt><dd dir="ltr"><code>{{ $detail->event_key ?: '—' }}</code></dd></div>
                    <div><dt class="text-xs text-slate-400">TemplateId</dt><dd dir="ltr">{{ $detail->smsir_template_id ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-400">حالت</dt><dd>{{ $detail->delivery_mode }}</dd></div>
                    <div><dt class="text-xs text-slate-400">SMS.ir</dt><dd>{{ $detail->approvalLabel() }}</dd></div>
                </dl>
                <div class="mb-3 rounded-lg bg-slate-50 p-3 text-sm whitespace-pre-wrap">{{ $detail->sample_text }}</div>
                <div class="space-y-1">
                    @foreach ($detail->variables ?? [] as $var)
                        <div class="text-xs text-slate-600">
                            <strong dir="ltr">#{{ $var['name'] ?? '' }}#</strong>
                            — {{ $var['label'] ?? '' }}
                            @if(!empty($var['example'])) <span class="text-slate-400">(نمونه: {{ $var['example'] }})</span> @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if ($showTest)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-4" wire:click.self="closeModals">
            <div class="w-full max-w-lg rounded-xl bg-white shadow-xl my-8 p-5">
                <h3 class="mb-3 text-base font-semibold">ارسال آزمایشی پترن</h3>
                <p class="mb-4 text-xs text-amber-700 bg-amber-50 border border-amber-100 rounded-lg p-2">
                    فقط با تأیید مدیر و حداکثر ۵ بار در ساعت. در محیط واقعی ممکن است اعتبار SMS.ir کسر شود.
                </p>
                <div class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">موبایل</label>
                        <input type="text" wire:model="test_mobile" class="w-full rounded-lg border px-3 py-2 text-sm" dir="ltr" placeholder="0912xxxxxxx">
                        @error('test_mobile') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">متغیرها (JSON)</label>
                        <textarea wire:model="test_vars_json" rows="6" class="w-full rounded-lg border px-3 py-2 text-xs font-mono" dir="ltr"></textarea>
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="closeModals" class="rounded-lg border px-4 py-2 text-sm">انصراف</button>
                    <button type="button" wire:click="sendTest" wire:confirm="ارسال آزمایشی انجام شود؟" class="rounded-lg px-4 py-2 text-sm text-white" style="background:#b45309;">
                        ارسال آزمایشی
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
