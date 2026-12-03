@section('title', 'لیست بازاریابان')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4">
        <div class="kp-page-header mb-4">
            <h4 class="kp-page-title">بازاریابان</h4>
        </div>
        <div class="flex flex-wrap gap-2 mb-4">
            <input type="search" wire:model.live.debounce.400ms="search" class="border rounded-lg px-3 py-2 text-sm flex-1 min-w-[200px]" placeholder="جستجو…">
            <select wire:model.live="status" class="border rounded-lg px-3 py-2 text-sm">
                <option value="">همه وضعیت‌ها</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <table class="w-full text-sm text-right">
            <thead class="border-b text-kp-text-500">
                <tr>
                    <th class="py-2">نام</th>
                    <th>موبایل</th>
                    <th>وضعیت</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($marketers as $m)
                    <tr class="border-b border-slate-50">
                        <td class="py-2">{{ trim($m->user?->name.' '.($m->user?->last_name ?? '')) }}</td>
                        <td dir="ltr">{{ $m->user?->phone }}</td>
                        <td>{{ $m->statusLabel() }}</td>
                        <td>
                            @if ($m->status === \Packages\Marketing\Models\MarketerProfile::STATUS_APPROVED)
                                <button type="button" class="btn-kp-ghost btn-sm" wire:click="$set('actingId', {{ $m->id }})">تعلیق</button>
                            @elseif (in_array($m->status, [\Packages\Marketing\Models\MarketerProfile::STATUS_SUSPENDED, \Packages\Marketing\Models\MarketerProfile::STATUS_REJECTED], true))
                                <button type="button" class="btn-kp-primary btn-sm" wire:click="reactivate({{ $m->id }})">فعال‌سازی</button>
                            @endif
                        </td>
                    </tr>
                    @if ($actingId === $m->id)
                        <tr><td colspan="4" class="pb-3">
                            <textarea wire:model="reason" rows="2" class="w-full border rounded-lg p-2 text-sm"></textarea>
                            <button type="button" class="btn-kp-primary btn-sm mt-2" wire:click="suspend({{ $m->id }})">تعلیق</button>
                        </td></tr>
                    @endif
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $marketers->links() }}</div>
    </div>
</div>