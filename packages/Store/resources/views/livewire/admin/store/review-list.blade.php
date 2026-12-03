@section('title', 'نظرات سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'نظرات', 'crumb' => 'نظرات'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">نظرات محصولات</h4>
                <p class="kp-page-subtitle">تأیید یا رد بازخورد خریداران سخت‌افزار</p>
            </div>
        </div>
        <div class="p-4">
            @include('livewire.admin.store.partials.flash')

            <div class="mb-4" style="max-width:220px">
                <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت</label>
                <select class="w-full input-kp select-kp" wire:model.live="status">
                    <option value="">همه</option>
                    <option value="pending">در انتظار</option>
                    <option value="approved">تأییدشده</option>
                    <option value="rejected">ردشده</option>
                </select>
            </div>

            @if ($reviews->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-star empty-icon"></i>
                    <h3>نظری ثبت نشده</h3>
                    <p>نظرات خریداران پس از ارسال اینجا بررسی می‌شوند.</p>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th>محصول</th>
                                <th style="width:90px;">امتیاز</th>
                                <th>عنوان / متن</th>
                                <th style="width:110px;">وضعیت</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reviews as $r)
                                @php
                                    $badge = match ($r->status) {
                                        'approved' => ['badge-kp-success', 'تأییدشده'],
                                        'rejected' => ['badge-kp-inactive', 'ردشده'],
                                        default => ['badge-kp-warning', 'در انتظار'],
                                    };
                                @endphp
                                <tr>
                                    <td style="font-weight:600;">{{ $r->product?->name }}</td>
                                    <td>
                                        <span style="color:#93B029">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <i class="{{ $i <= $r->rating ? 'fas' : 'far' }} fa-star" style="font-size:.7rem"></i>
                                            @endfor
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-weight:600;">{{ $r->title }}</div>
                                        <div class="text-muted" style="font-size:.82rem">{{ \Illuminate\Support\Str::limit($r->body, 90) }}</div>
                                    </td>
                                    <td><span class="badge-kp {{ $badge[0] }}">{{ $badge[1] }}</span></td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <button type="button" class="kp-icon-btn kp-icon-btn--success" wire:click="setStatus({{ $r->id }}, 'approved')" title="تأیید" aria-label="تأیید">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="setStatus({{ $r->id }}, 'rejected')" title="رد" aria-label="رد">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $reviews->links() }}</div>
            @endif
        </div>
    </div>
</div>
