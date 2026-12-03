@section('title', 'جزئیات درخواست بازاریاب')

<div class="kp-crm-root space-y-4">
    @if (session()->has('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 text-red-700 px-4 py-3 text-sm">
            <ul class="list-disc pr-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
                <a href="{{ route('admin.marketer.applications') }}" class="text-sm text-slate-500 hover:text-slate-700">← بازگشت</a>
                <h4 class="kp-page-title mt-2">{{ trim(($profile->user?->name ?? '').' '.($profile->user?->last_name ?? '')) }}</h4>
                <p class="text-sm text-slate-500" dir="ltr">{{ $profile->user?->phone }}</p>
            </div>
            <span class="rounded-full bg-slate-100 text-slate-700 px-3 py-1 text-xs">{{ $profile->statusLabel() }}</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="rounded-2xl border border-slate-100 p-4 space-y-2 text-sm">
                <h5 class="font-semibold mb-2">اطلاعات بازاریاب</h5>
                <div>نام پدر: {{ $profile->father_name ?: '—' }}</div>
                <div>کد ملی: {{ $profile->maskedNationalId() ?: '—' }}</div>
                <div>نشانی: {{ $profile->address ?: '—' }}</div>
                <div>شبا: <span dir="ltr">{{ $profile->maskedIban() ?: '—' }}</span></div>
                <div>تأیید تعلق شبا: {{ $profile->iban_ownership_confirmed ? 'بله' : 'خیر' }}</div>
                <div>تکمیل اطلاعات:
                    @if ($completeness['complete'])
                        <span class="text-emerald-700">کامل</span>
                    @else
                        <span class="text-amber-700">ناقص ({{ implode('، ', $completeness['missing']) }})</span>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 p-4 space-y-3 text-sm">
                <h5 class="font-semibold">کارشناس و وضعیت</h5>
                <div>
                    <label class="text-xs text-slate-500">کارشناس مسئول</label>
                    <select wire:model="assigned_agent_id" class="mt-1 w-full border rounded-xl px-3 py-2">
                        <option value="">—</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}">{{ trim($agent->name.' '.($agent->last_name ?? '')) }}</option>
                        @endforeach
                    </select>
                    <button type="button" wire:click="assignAgent" class="btn-kp-ghost btn-sm mt-2">ذخیره کارشناس</button>
                </div>
                <div>
                    <label class="text-xs text-slate-500">تغییر وضعیت</label>
                    <select wire:model="workflowStatus" class="mt-1 w-full border rounded-xl px-3 py-2">
                        @foreach ($statuses as $key => $label)
                            @if ($key !== 'pending')
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endif
                        @endforeach
                    </select>
                    <textarea wire:model="reason" rows="2" class="mt-2 w-full border rounded-xl px-3 py-2" placeholder="یادداشت/دلیل (برای رد الزامی)"></textarea>
                    <div class="flex flex-wrap gap-2 mt-2">
                        <button type="button" wire:click="changeStatus" class="btn-kp-ghost btn-sm">اعمال وضعیت</button>
                        <button type="button" wire:click="reject" class="btn-kp-ghost btn-sm text-red-600">رد درخواست</button>
                        @if ($profile->status === \Packages\Marketing\Models\MarketerProfile::STATUS_MANAGER_APPROVAL_PENDING)
                            <button type="button" wire:click="approveFinal" class="btn-kp-primary btn-sm"
                                wire:confirm="فعال‌سازی حساب بازاریاب تأیید می‌شود؟">تأیید نهایی و فعال‌سازی</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4 md:p-6">
        <h5 class="font-semibold mb-3">نرخ محصولات و وضعیت همکاری</h5>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-slate-500 border-b">
                        <th class="py-2 text-right">محصول</th>
                        <th class="text-right">وضعیت</th>
                        <th class="text-right">نرخ٪</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rateItems as $index => $item)
                        <tr class="border-b border-slate-50">
                            <td class="py-2">{{ $item['product_name'] }}</td>
                            <td>
                                <select wire:model="rateItems.{{ $index }}.cooperation_status" class="border rounded-lg px-2 py-1">
                                    <option value="unset">نامشخص</option>
                                    <option value="agreed">دارای نرخ توافق‌شده</option>
                                    <option value="excluded">عدم همکاری</option>
                                </select>
                            </td>
                            <td>
                                <input type="text" wire:model="rateItems.{{ $index }}.rate_percent" class="border rounded-lg px-2 py-1 w-24" dir="ltr">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap gap-2 mt-3">
            <button type="button" wire:click="saveRates" class="btn-kp-primary btn-sm">ذخیره نرخ‌ها</button>
            <button type="button" wire:click="issueFinal" class="btn-kp-ghost btn-sm"
                wire:confirm="قرارداد نهایی با Snapshot فعلی صادر شود؟">صدور قرارداد نهایی</button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4">
            <h5 class="font-semibold mb-2">قرارداد عمومی</h5>
            @if ($generalContract)
                <p class="text-sm">شماره: {{ $generalContract->contract_number }}</p>
                <p class="text-sm">وضعیت: {{ $generalContract->status }}</p>
                <a class="btn-kp-ghost btn-sm mt-2 inline-flex" href="{{ route('admin.marketer.contracts.pdf', $generalContract) }}" target="_blank">PDF</a>
            @else
                <p class="text-sm text-slate-500">هنوز صادر/پذیرش نشده است.</p>
            @endif
        </div>
        <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4">
            <h5 class="font-semibold mb-2">قرارداد نهایی</h5>
            @if ($finalContract)
                <p class="text-sm">شماره: {{ $finalContract->contract_number }}</p>
                <p class="text-sm">وضعیت: {{ $finalContract->status }}</p>
                <a class="btn-kp-ghost btn-sm mt-2 inline-flex" href="{{ route('admin.marketer.contracts.pdf', $finalContract) }}" target="_blank">PDF</a>
            @else
                <p class="text-sm text-slate-500">صادر نشده است.</p>
            @endif
        </div>
    </div>

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4 md:p-6">
        <h5 class="font-semibold mb-3">ثبت تماس / یادداشت</h5>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <select wire:model="noteType" class="border rounded-xl px-3 py-2 text-sm">
                <option value="note">یادداشت</option>
                <option value="call">تماس</option>
                <option value="status_change">تغییر وضعیت</option>
            </select>
            <div class="md:col-span-2">
                <textarea wire:model="noteBody" rows="2" class="w-full border rounded-xl px-3 py-2 text-sm" placeholder="متن پیگیری"></textarea>
            </div>
            <button type="button" wire:click="addNote" class="btn-kp-primary">ثبت</button>
        </div>
        <div class="mt-4 space-y-2">
            @forelse ($profile->applicationNotes->sortByDesc('id') as $note)
                <div class="rounded-xl bg-slate-50 px-3 py-2 text-sm">
                    <div class="text-xs text-slate-500">
                        {{ optional($note->created_at)->format('Y/m/d H:i') }} —
                        {{ trim(($note->author?->name ?? '').' '.($note->author?->last_name ?? '')) }}
                        ({{ $note->type }})
                    </div>
                    <div class="mt-1">{{ $note->body }}</div>
                </div>
            @empty
                <p class="text-sm text-slate-500">یادداشتی ثبت نشده است.</p>
            @endforelse
        </div>
    </div>
</div>
