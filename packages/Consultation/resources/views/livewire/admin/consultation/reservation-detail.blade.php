@php
    use App\Helpers\FormatHelper;
    use Packages\Consultation\Models\ConsultationReservation;

    $badgeMap = [
        'pending_payment' => ['badge-kp-warning', 'fas fa-hourglass-half'],
        'confirmed' => ['badge-kp-success', 'fas fa-circle-check'],
        'in_progress' => ['badge-kp-info', 'fas fa-spinner'],
        'completed' => ['badge-kp-info', 'fas fa-circle-check'],
        'cancelled' => ['badge-kp-danger', 'fas fa-ban'],
        'no_show' => ['badge-kp-danger', 'fas fa-user-slash'],
        'refunded' => ['badge-kp-neutral', 'fas fa-rotate-left'],
        'expired' => ['badge-kp-neutral', 'fas fa-clock'],
    ];
    [$badge, $statusIcon] = $badgeMap[$reservation->status] ?? ['badge-kp-neutral', 'fas fa-circle-question'];
@endphp

<div class="kp-dash">
    <div class="kp-panel" style="margin-bottom:14px;">
        <div class="kp-page-header">
            <div>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <h4 class="kp-page-title" style="margin:0;">رزرو {{ $reservation->reservation_number }}</h4>
                    <span class="badge-kp {{ $badge }}"><i class="{{ $statusIcon }}" style="font-size:9px;"></i> {{ $statusLabels[$reservation->status] ?? $reservation->status }}</span>
                    @if($reservation->source === 'admin')
                        <span class="badge-kp badge-kp-gold">ثبت دستی</span>
                    @endif
                </div>
                <p class="kp-page-subtitle">ثبت‌شده در {{ FormatHelper::faDateTime($reservation->created_at) }}</p>
            </div>
            <a href="{{ route('consultation.admin.reservations') }}" class="btn-kp-ghost btn-kp-sm"><i class="fas fa-arrow-right"></i> بازگشت به فهرست</a>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="kp-flash-item success" style="margin-bottom:12px;">{{ session('success') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="kp-flash-item error" style="margin-bottom:12px;">{{ session('error') }}</div>
    @endif

    <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:14px;">

        {{-- ستون اصلی --}}
        <div>
            <div class="kp-panel" style="margin-bottom:14px;">
                <header class="kp-panel__head"><div class="kp-panel__title"><i class="far fa-user"></i> مشخصات مشتری و جلسه</div></header>
                <div class="kp-panel__body" style="padding-top:12px;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:9px;">
                        <div style="background:#F7FBF9;border-radius:9px;padding:9px 12px;font-size:12px;"><span style="color:#758078;">نام:</span> <b>{{ $reservation->fullName() }}</b></div>
                        <div style="background:#F7FBF9;border-radius:9px;padding:9px 12px;font-size:12px;"><span style="color:#758078;">موبایل:</span> <b style="direction:ltr;display:inline-block;">{{ FormatHelper::faNum($reservation->mobile) }}</b></div>
                        <div style="background:#F7FBF9;border-radius:9px;padding:9px 12px;font-size:12px;"><span style="color:#758078;">شرکت:</span> <b>{{ $reservation->company_name ?? '—' }}</b></div>
                        <div style="background:#F7FBF9;border-radius:9px;padding:9px 12px;font-size:12px;"><span style="color:#758078;">شهر:</span> <b>{{ $reservation->city ?? '—' }}</b></div>
                        <div style="background:#F7FBF9;border-radius:9px;padding:9px 12px;font-size:12px;"><span style="color:#758078;">نوع برگزاری:</span> <b>{{ $reservation->meetingType?->title }}</b></div>
                        <div style="background:#F7FBF9;border-radius:9px;padding:9px 12px;font-size:12px;"><span style="color:#758078;">مدت:</span> <b>{{ FormatHelper::faNum($reservation->duration_minutes) }} دقیقه</b></div>
                        <div style="background:#F7FBF9;border-radius:9px;padding:9px 12px;font-size:12px;"><span style="color:#758078;">زمان جلسه:</span> <b>{{ FormatHelper::faDate($reservation->starts_at) }} — {{ FormatHelper::faNum($reservation->starts_at->format('H:i')) }}</b></div>
                        <div style="background:#F7FBF9;border-radius:9px;padding:9px 12px;font-size:12px;"><span style="color:#758078;">موضوعات:</span> <b>{{ $reservation->topics->pluck('title_snapshot')->implode('، ') }}</b></div>
                        @if($reservation->customer_note)
                            <div style="grid-column:1/-1;background:#F7FBF9;border-radius:9px;padding:9px 12px;font-size:12px;"><span style="color:#758078;">شرح نیاز مشتری:</span> <b>{{ $reservation->customer_note }}</b></div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="kp-panel">
                <header class="kp-panel__head"><div class="kp-panel__title"><i class="fas fa-clock-rotate-left"></i> تاریخچه تغییر وضعیت</div></header>
                <div class="kp-panel__body" style="padding-top:6px;">
                    <ul style="list-style:none;margin:0;padding:0;">
                        @foreach($reservation->statusHistories as $history)
                            <li style="display:flex;justify-content:space-between;gap:10px;padding:9px 0;border-bottom:1px dashed #EFF2EF;font-size:11.5px;">
                                <span>{{ $history->fromLabel() }} → <b>{{ $history->toLabel() }}</b>
                                    @if($history->note)<span style="color:#758078;">— {{ \Illuminate\Support\Str::limit($history->note, 70) }}</span>@endif
                                    @if($history->user)<span style="color:#9AA69D;">({{ $history->user->name }})</span>@endif
                                </span>
                                <span style="color:#9AA69D;white-space:nowrap;">{{ FormatHelper::faDateTime($history->created_at) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        {{-- ستون عملیات --}}
        <div>
            <div class="kp-panel" style="margin-bottom:14px;">
                <header class="kp-panel__head"><div class="kp-panel__title"><i class="fas fa-arrows-rotate"></i> تغییر وضعیت</div></header>
                <div class="kp-panel__body" style="padding-top:12px;">
                    @if(count($allowedTargets) > 0)
                        <label class="form-label">وضعیت جدید</label>
                        <select wire:model="new_status" class="input-kp select-kp mb-3">
                            <option value="">— انتخاب وضعیت —</option>
                            @foreach($allowedTargets as $target)
                                <option value="{{ $target }}">{{ $statusLabels[$target] }}</option>
                            @endforeach
                        </select>
                        <label class="form-label">توضیحات</label>
                        <textarea wire:model="transition_note" rows="2" class="input-kp mb-3" placeholder="دلیل تغییر وضعیت"></textarea>
                        <button type="button" wire:click="applyStatus" class="btn-kp-primary btn-kp-sm w-full">اعمال تغییر وضعیت</button>
                    @else
                        <div class="kp-mini-empty" style="padding:14px;"><i class="fas fa-lock"></i><span>این وضعیت نهایی است و گذاری از آن مجاز نیست.</span></div>
                    @endif
                </div>
            </div>

            <div class="kp-panel" style="margin-bottom:14px;">
                <header class="kp-panel__head">
                    <div class="kp-panel__title"><i class="far fa-calendar"></i> زمان جلسه</div>
                    @if(in_array($reservation->status, ['pending_payment', 'confirmed']))
                        <button type="button" wire:click="openReschedule" class="btn-kp-outline btn-kp-sm">تغییر زمان</button>
                    @endif
                </header>
                <div class="kp-panel__body" style="padding-top:12px;">
                    <div style="font-size:13px;font-weight:800;">{{ FormatHelper::faDate($reservation->starts_at) }}</div>
                    <div style="font-size:12px;color:#758078;margin-top:4px;">
                        ساعت {{ FormatHelper::faNum($reservation->starts_at->format('H:i')) }} تا {{ FormatHelper::faNum($reservation->ends_at->format('H:i')) }}
                    </div>

                    @if($showReschedule)
                        <div style="margin-top:12px;border-top:1px dashed #EFF2EF;padding-top:12px;">
                            <label class="form-label">روز جدید</label>
                            <input type="date" wire:model="rescheduleDate" wire:change="loadRescheduleSlots" class="input-kp mb-3" style="direction:ltr;">
                            @if(count($rescheduleSlots) > 0)
                                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;">
                                    @foreach($rescheduleSlots as $slot)
                                        <button type="button" wire:click="$set('rescheduleSlot', '{{ $slot['start'] }}')"
                                                class="badge-kp {{ $rescheduleSlot === $slot['start'] ? 'badge-kp-success' : 'badge-kp-neutral' }}" style="cursor:pointer;direction:ltr;">
                                            {{ $slot['start'] }}
                                        </button>
                                    @endforeach
                                </div>
                            @elseif($rescheduleDate)
                                <div class="kp-mini-empty" style="padding:10px;"><span>ساعت آزادی برای این روز یافت نشد.</span></div>
                            @endif
                            @error('rescheduleSlot') <p class="error-text">{{ $message }}</p> @enderror
                            <button type="button" wire:click="applyReschedule" class="btn-kp-primary btn-kp-sm w-full">ثبت زمان جدید</button>
                        </div>
                    @endif
                </div>
            </div>

            <div class="kp-panel" style="margin-bottom:14px;">
                <header class="kp-panel__head"><div class="kp-panel__title"><i class="fas fa-credit-card"></i> پرداخت</div></header>
                <div class="kp-panel__body" style="padding-top:12px;">
                    <div style="display:flex;justify-content:space-between;font-size:12px;padding:6px 0;"><span style="color:#758078;">مبلغ نهایی</span><b class="kp-cell-num">{{ FormatHelper::faMoney($reservation->amount_total) }}</b></div>
                    <div style="display:flex;justify-content:space-between;font-size:12px;padding:6px 0;"><span style="color:#758078;">پرداخت شده</span><b>{{ $reservation->paid_at ? FormatHelper::faDateTime($reservation->paid_at) : '—' }}</b></div>
                    @if($reservation->order)
                        <div style="display:flex;justify-content:space-between;font-size:12px;padding:6px 0;"><span style="color:#758078;">سفارش متصل</span><b style="direction:ltr;">{{ $reservation->order->order_number }}</b></div>
                        <a href="{{ route('admin.crm.orders.show', $reservation->order) }}" class="btn-kp-ghost btn-kp-sm w-full" style="margin-top:6px;">مشاهده سفارش و تراکنش‌ها</a>
                    @else
                        <div style="font-size:11px;color:#758078;">سفارش پرداختی برای این رزرو ایجاد نشده است (ثبت دستی).</div>
                    @endif
                </div>
            </div>

            <div class="kp-panel">
                <header class="kp-panel__head"><div class="kp-panel__title"><i class="far fa-pen-to-square"></i> یادداشت‌ها و نتیجه جلسه</div></header>
                <div class="kp-panel__body" style="padding-top:12px;">
                    @if($reservation->meetingType?->key === 'online')
                        <label class="form-label">لینک جلسه آنلاین</label>
                        <input type="url" wire:model="meeting_link" class="input-kp mb-3" style="direction:ltr;" placeholder="https://…">
                    @endif
                    <label class="form-label">نتیجه جلسه</label>
                    <textarea wire:model="result_note" rows="3" class="input-kp mb-3" placeholder="خلاصه جلسه و اقدامات توافق‌شده"></textarea>
                    <label class="form-label">یادداشت داخلی</label>
                    <textarea wire:model="admin_note" rows="2" class="input-kp mb-3"></textarea>
                    <button type="button" wire:click="saveNotes" class="btn-kp-primary btn-kp-sm w-full">ذخیره یادداشت‌ها</button>
                </div>
            </div>
        </div>
    </div>
</div>
