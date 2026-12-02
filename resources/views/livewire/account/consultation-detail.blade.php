<!--acc-root-->
<div>
@php
    use App\Helpers\FormatHelper;
    use App\Models\Consultation\ConsultationReservation;

    $m = [
        'pending_payment' => ['acc-badge--warning', 'در انتظار پرداخت', 'fas fa-hourglass-half'],
        'confirmed' => ['acc-badge--success', 'قطعی‌شده', 'fas fa-circle-check'],
        'in_progress' => ['acc-badge--info', 'در حال برگزاری', 'fas fa-spinner'],
        'completed' => ['acc-badge--info', 'برگزارشده', 'fas fa-circle-check'],
        'cancelled' => ['acc-badge--danger', 'لغوشده', 'fas fa-ban'],
        'expired' => ['acc-badge--neutral', 'منقضی', 'fas fa-clock'],
        'no_show' => ['acc-badge--danger', 'عدم حضور', 'fas fa-user-slash'],
        'refunded' => ['acc-badge--neutral', 'بازپرداخت شده', 'fas fa-rotate-left'],
    ];
    [$badge, $statusLabel, $statusIcon] = $m[$reservation->status] ?? ['acc-badge--neutral', $reservation->status, 'fas fa-circle-question'];

    $canCancel = in_array($reservation->status, [ConsultationReservation::STATUS_CONFIRMED, ConsultationReservation::STATUS_PENDING_PAYMENT], true);
@endphp

@include('livewire.account.partials.page-head', [
    'title' => 'جلسه مشاوره '.$reservation->reservation_number,
    'subtitle' => 'ثبت‌شده در '.FormatHelper::faDate($reservation->created_at),
    'actions' => '<a href="'.route('account.consultations').'" class="acc-btn acc-btn--ghost"><i class="fas fa-arrow-right"></i> بازگشت</a>
                  @if($reservation->status === \App\Models\Consultation\ConsultationReservation::STATUS_PENDING_PAYMENT && $reservation->hasPayableOrder())
                      <a href="'.route('consultation.status', ['number' => $reservation->reservation_number]).'" class="acc-btn acc-btn--gold"><i class="fas fa-credit-card"></i> تکمیل پرداخت</a>
                  @endif',
])

@if (session()->has('account_success'))
    <div class="acc-alert acc-alert--success"><i class="fas fa-circle-check"></i> {{ session('account_success') }}</div>
@endif

<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:14px;">

    <div style="display:flex;flex-direction:column;gap:14px;">
        {{-- مشخصات جلسه --}}
        <div class="acc-card" style="padding:16px 18px;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                <div style="font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="far fa-calendar-check" style="color:#076E57;"></i> مشخصات جلسه</div>
                <span class="acc-badge {{ $badge }}" style="font-size:12px;padding:5px 13px;"><i class="{{ $statusIcon }}" style="font-size:9px;"></i> {{ $statusLabel }}</span>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:13px;">
                <div style="background:#F7FBF9;border-radius:9px;padding:9px 13px;font-size:12px;"><span style="color:#454C59;">تاریخ:</span> <b>{{ FormatHelper::faDate($reservation->starts_at) }}</b></div>
                <div style="background:#F7FBF9;border-radius:9px;padding:9px 13px;font-size:12px;"><span style="color:#454C59;">ساعت:</span> <b>{{ FormatHelper::faNum($reservation->starts_at->format('H:i')) }} تا {{ FormatHelper::faNum($reservation->ends_at->format('H:i')) }}</b></div>
                <div style="background:#F7FBF9;border-radius:9px;padding:9px 13px;font-size:12px;"><span style="color:#454C59;">نوع برگزاری:</span> <b>{{ $meetingType?->title }}</b></div>
                <div style="background:#F7FBF9;border-radius:9px;padding:9px 13px;font-size:12px;"><span style="color:#454C59;">مدت:</span> <b>{{ FormatHelper::faNum($reservation->duration_minutes) }} دقیقه</b></div>
                <div style="grid-column:1/-1;background:#F7FBF9;border-radius:9px;padding:9px 13px;font-size:12px;"><span style="color:#454C59;">موضوعات:</span> <b>{{ $reservation->topics->pluck('title_snapshot')->implode('، ') }}</b></div>
                @if($reservation->consultant)
                    <div style="background:#F7FBF9;border-radius:9px;padding:9px 13px;font-size:12px;"><span style="color:#454C59;">مشاور:</span> <b>{{ $reservation->consultant->name }}</b></div>
                @endif
            </div>
            @if($reservation->customer_note)
                <div style="margin-top:11px;background:#F7FBF9;border-radius:9px;padding:9px 13px;font-size:12px;"><span style="color:#454C59;">شرح نیاز شما:</span> {{ $reservation->customer_note }}</div>
            @endif
        </div>

        {{-- راهنمای برگزاری --}}
        @if(in_array($reservation->status, [ConsultationReservation::STATUS_CONFIRMED, ConsultationReservation::STATUS_IN_PROGRESS], true))
            <div class="acc-card" style="padding:16px 18px;background:#E8F1EE;border-color:#D5E6DE;">
                <div style="font-size:13px;font-weight:800;color:#245F4F;margin-bottom:8px;display:flex;align-items:center;gap:8px;"><i class="fas fa-circle-info"></i> راهنمای برگزاری</div>
                @if($meetingType?->key === 'online')
                    @if($reservation->meeting_link)
                        <a href="{{ $reservation->meeting_link }}" target="_blank" rel="noopener" class="acc-btn acc-btn--primary" style="margin-bottom:8px;"><i class="fas fa-video"></i> ورود به جلسه آنلاین</a>
                    @else
                        <div style="font-size:12px;color:#245F4F;line-height:2;">{{ $onlineNote }}</div>
                    @endif
                @elseif($meetingType?->key === 'in_person')
                    <div style="font-size:12px;color:#245F4F;line-height:2;"><i class="fas fa-location-dot" style="margin-inline-end:5px;"></i> محل برگزاری: {{ $address ?: 'پس از قطعی‌شدن اعلام می‌شود' }}</div>
                @else
                    <div style="font-size:12px;color:#245F4F;line-height:2;">
                        @if(($meetingType?->setting('call_direction', 'consultant')) === 'customer')
                            <i class="fas fa-phone-volume" style="margin-inline-end:5px;"></i> در ساعت مقرر، لطفاً با پشتیبانی تماس بگیرید.
                        @else
                            <i class="fas fa-phone-volume" style="margin-inline-end:5px;"></i> در ساعت مقرر، مشاور با شماره شما تماس می‌گیرد.
                        @endif
                    </div>
                @endif
            </div>
        @endif

        {{-- نتیجه جلسه (در صورت انتشار) --}}
        @if($reservation->status === ConsultationReservation::STATUS_COMPLETED && $reservation->result_note)
            <div class="acc-card" style="padding:16px 18px;">
                <div style="font-size:13px;font-weight:800;margin-bottom:8px;display:flex;align-items:center;gap:8px;"><i class="far fa-file-lines" style="color:#076E57;"></i> نتیجه جلسه</div>
                <div style="font-size:12.5px;line-height:2;color:#13141C;">{{ $reservation->result_note }}</div>
            </div>
        @endif

        {{-- تاریخچه --}}
        <div class="acc-card">
            <div style="padding:14px 18px 6px;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="fas fa-clock-rotate-left" style="color:#076E57;"></i> تاریخچه رزرو</div>
            <ul style="list-style:none;margin:0;padding:4px 18px 14px;">
                @foreach($reservation->statusHistories as $history)
                    <li style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px dashed #EFF2EF;font-size:11.5px;">
                        <span>{{ $history->fromLabel() }} → <b>{{ $history->toLabel() }}</b>
                            @if($history->note)<span style="color:#454C59;">— {{ \Illuminate\Support\Str::limit($history->note, 60) }}</span>@endif
                        </span>
                        <span style="color:#9AA69D;white-space:nowrap;">{{ FormatHelper::faDate($history->created_at) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:14px;">
        {{-- پرداخت --}}
        <div class="acc-card" style="padding:16px 18px;">
            <div style="font-size:13px;font-weight:800;margin-bottom:10px;display:flex;align-items:center;gap:8px;"><i class="fas fa-credit-card" style="color:#076E57;"></i> اطلاعات پرداخت</div>
            <div style="display:flex;justify-content:space-between;padding:7px 0;font-size:12px;"><span style="color:#454C59;">مبلغ جلسه</span><span class="acc-num">{{ FormatHelper::faMoney($reservation->amount_total) }}</span></div>
            <div style="display:flex;justify-content:space-between;padding:7px 0;font-size:12px;"><span style="color:#454C59;">وضعیت پرداخت</span><span>{{ $reservation->paid_at ? FormatHelper::faDateTime($reservation->paid_at) : 'پرداخت نشده' }}</span></div>
            @if($reservation->order)
                <div style="display:flex;justify-content:space-between;padding:7px 0;font-size:12px;"><span style="color:#454C59;">سفارش متصل</span><span style="direction:ltr;">{{ $reservation->order->order_number }}</span></div>
            @endif
            @if($reservation->status === ConsultationReservation::STATUS_PENDING_PAYMENT && $reservation->hasPayableOrder())
                <a href="{{ route('consultation.status', ['number' => $reservation->reservation_number]) }}" class="acc-btn acc-btn--gold w-full" style="justify-content:center;margin-top:10px;"><i class="fas fa-credit-card"></i> تکمیل پرداخت</a>
            @endif
        </div>

        {{-- عملیات --}}
        @if($canCancel)
            <div class="acc-card" style="padding:16px 18px;">
                <div style="font-size:13px;font-weight:800;margin-bottom:8px;display:flex;align-items:center;gap:8px;"><i class="fas fa-sliders" style="color:#076E57;"></i> عملیات</div>
                @if($reservation->status === ConsultationReservation::STATUS_CONFIRMED && $reservation->starts_at->gt(now()))
                    <div style="font-size:11.5px;color:#454C59;line-height:2;margin-bottom:10px;">
                        تغییر زمان جلسه از طریق پشتیبانی و طبق قوانین زیر انجام می‌شود.
                    </div>
                    <button type="button" wire:click="cancel({{ $reservation->id }})" wire:confirm="آیا از لغو این جلسه مطمئن هستید؟"
                            style="width:100%;display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:10px;padding:10px;font-size:12px;font-weight:700;cursor:pointer;border:1px solid #F0CFCB;background:#FAE9E7;color:#AD443C;font-family:inherit;">
                        <i class="fas fa-ban"></i> لغو جلسه
                    </button>
                @endif
                <div style="font-size:11px;color:#454C59;line-height:2;margin-top:10px;">
                    <i class="fas fa-rotate-left" style="color:#93B029;margin-inline-end:4px;"></i> {{ $cancellationPolicy }}
                    <br><i class="fas fa-clock-rotate-left" style="color:#93B029;margin-inline-end:4px;"></i> {{ $reschedulePolicy }}
                </div>
            </div>
        @endif
    </div>
</div>

<style>
    @media (max-width: 991.98px) {
        [style*="grid-template-columns:1.4fr 1fr"] { grid-template-columns:1fr !important; }
    }
</style>

</div>
