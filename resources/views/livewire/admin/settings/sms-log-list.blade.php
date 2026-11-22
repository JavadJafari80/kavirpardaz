<div class="space-y-4" dir="rtl">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-kp-text-900">تاریخچه ارسال پیامک</h1>
            <p class="text-sm text-kp-text-500 mt-1">وضعیت sent از delivered جدا است؛ تحویل فقط پس از تأیید ارائه‌دهنده ثبت می‌شود.</p>
        </div>
        <a href="{{ route('admin.settings.sms-patterns') }}" class="premium-save-btn" style="background:#0f3d2e;">پترن‌های پیامک</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
        <input type="text" wire:model.live.debounce.400ms="search" class="rtl-technical-input" placeholder="جستجو موبایل / رویداد / شناسه پیام">
        <select wire:model.live="status" class="premium-select-field w-100">
            <option value="">همه وضعیت‌ها</option>
            <option value="queued">در صف</option>
            <option value="sent">ارسال‌شده</option>
            <option value="delivered">تحویل‌شده</option>
            <option value="failed">ناموفق</option>
            <option value="skipped">ردشده / مسدود</option>
        </select>
        <select wire:model.live="event_key" class="premium-select-field w-100">
            <option value="">همه رویدادها</option>
            @foreach ($events as $event)
                <option value="{{ $event }}">{{ $event }}</option>
            @endforeach
        </select>
        <button type="button" wire:click="resetFilters" class="premium-save-btn" style="background:#5a6b63;">بازنشانی فیلتر</button>
    </div>

    <div class="overflow-x-auto rounded-lg border border-kp-border-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-kp-surface-50 text-kp-text-700">
                <tr>
                    <th class="px-3 py-2 text-right">#</th>
                    <th class="px-3 py-2 text-right">موبایل</th>
                    <th class="px-3 py-2 text-right">رویداد</th>
                    <th class="px-3 py-2 text-right">Pattern ID</th>
                    <th class="px-3 py-2 text-right">وضعیت</th>
                    <th class="px-3 py-2 text-right">شناسه پیام</th>
                    <th class="px-3 py-2 text-right">درخواست</th>
                    <th class="px-3 py-2 text-right">ارسال</th>
                    <th class="px-3 py-2 text-right">خطا</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr class="border-t border-kp-border-100">
                        <td class="px-3 py-2">{{ $log->id }}</td>
                        <td class="px-3 py-2 font-mono dir-ltr text-left">{{ $log->maskedMobile() }}</td>
                        <td class="px-3 py-2">
                            <div>{{ $log->event_key }}</div>
                            <div class="text-xs text-kp-text-500">{{ $log->pattern?->title }}</div>
                        </td>
                        <td class="px-3 py-2 font-mono dir-ltr text-left">{{ $log->smsir_template_id ?: '—' }}</td>
                        <td class="px-3 py-2">{{ $log->statusLabel() }}</td>
                        <td class="px-3 py-2 font-mono dir-ltr text-left text-xs">{{ $log->provider_message_id ?: '—' }}</td>
                        <td class="px-3 py-2 text-xs">{{ optional($log->requested_at)->format('Y-m-d H:i') }}</td>
                        <td class="px-3 py-2 text-xs">{{ optional($log->sent_at)->format('Y-m-d H:i') ?: '—' }}</td>
                        <td class="px-3 py-2 text-xs text-red-700">
                            @if ($log->error_code || $log->error_message)
                                <span title="{{ $log->error_message }}">{{ $log->error_code ?: 'err' }}</span>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-3 py-8 text-center text-kp-text-500">هنوز تاریخچه‌ای ثبت نشده است.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $logs->links() }}</div>
</div>
