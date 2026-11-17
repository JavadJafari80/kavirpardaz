@extends('layouts.public')

@section('title_suffix', '| وضعیت رزرو مشاوره')

@php
    use App\Helpers\FormatHelper;
use App\Services\Consultation\ConsultationSettings;

    $statusStyles = [
        'pending_payment' => ['background:#FAF0DF;color:#9A651D;', 'fas fa-hourglass-half'],
        'confirmed' => ['background:#EAF5EF;color:#267152;', 'fas fa-circle-check'],
        'in_progress' => ['background:#E8F1EE;color:#245F4F;', 'fas fa-spinner'],
        'completed' => ['background:#E8F1EE;color:#245F4F;', 'fas fa-circle-check'],
        'cancelled' => ['background:#FAE9E7;color:#AD443C;', 'fas fa-ban'],
        'no_show' => ['background:#FAE9E7;color:#AD443C;', 'fas fa-user-slash'],
        'refunded' => ['background:#EEF0EF;color:#6E7972;', 'fas fa-rotate-left'],
        'expired' => ['background:#FAE9E7;color:#AD443C;', 'fas fa-clock'],
    ];
    [$statusStyle, $statusIcon] = $statusStyles[$reservation->status] ?? ['background:#EEF0EF;color:#6E7972;', 'fas fa-circle-question'];
@endphp

@section('content')
<section style="background:#F7F8F5; padding:34px 0 60px;">
    <div class="kpa-container" style="max-width: 760px;">

        <div style="background:#fff;border:1px solid #E6EBE7;border-radius:14px;overflow:hidden;">
            <div style="padding:18px 22px;border-bottom:1px solid #E6EBE7;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <div>
                    <div style="font-size:11px;color:#758078;">شماره رزرو</div>
                    <div style="font-size:15px;font-weight:800;color:#202923;direction:ltr;text-align:right;">{{ $reservation->reservation_number }}</div>
                </div>
                <span style="display:inline-flex;align-items:center;gap:7px;padding:6px 14px;border-radius:99px;font-size:11.5px;font-weight:700;{{ $statusStyle }}">
                    <i class="{{ $statusIcon }}"></i> {{ $statusLabel }}
                </span>
            </div>

            <div style="padding:20px 22px;">
                @if (session('errors') && session('errors')->has('payment') || $errors->has('payment'))
                    <div style="background:#FAE9E7;color:#AD443C;border:1px solid #F0CFCB;border-radius:9px;padding:11px 14px;font-size:12px;margin-bottom:16px;">
                        <i class="fas fa-circle-exclamation" style="margin-inline-end:6px;"></i>
                        {{ $errors->first('payment') ?? session('errors')->first('payment') }}
                    </div>
                @endif

                {{-- پیام وضعیت --}}
                @if($reservation->status === \App\Models\Consultation\ConsultationReservation::STATUS_PENDING_PAYMENT)
                    <div style="background:#FDFBF4;border:1px solid #F0E6CC;border-radius:11px;padding:14px 16px;margin-bottom:18px;font-size:12.5px;line-height:2;">
                        <i class="fas fa-hourglass-half" style="color:#C8A24A;margin-inline-end:6px;"></i>
                        جلسه شما برای زمان انتخاب‌شده رزرو موقت شده است. پرداخت را تا
                        <b>{{ FormatHelper::faNum(ConsultationSettings::paymentDeadlineMinutes()) }} دقیقه</b> تکمیل کنید؛
                        در غیر این صورت رزرو به‌صورت خودکار آزاد می‌شود.
                    </div>
                @elseif($reservation->status === \App\Models\Consultation\ConsultationReservation::STATUS_CONFIRMED)
                    <div style="background:#EAF5EF;border:1px solid #CFE7D9;border-radius:11px;padding:14px 16px;margin-bottom:18px;font-size:12.5px;line-height:2;color:#267152;">
                        <i class="fas fa-circle-check" style="margin-inline-end:6px;"></i>
                        پرداخت شما با موفقیت انجام شد و جلسه قطعی شد.
                    </div>
                @elseif($reservation->status === \App\Models\Consultation\ConsultationReservation::STATUS_EXPIRED)
                    <div style="background:#FAE9E7;border:1px solid #F0CFCB;border-radius:11px;padding:14px 16px;margin-bottom:18px;font-size:12.5px;line-height:2;color:#AD443C;">
                        <i class="fas fa-clock" style="margin-inline-end:6px;"></i>
                        مهلت پرداخت این رزرو به پایان رسید. برای رزرو جلسه جدید از صفحه رزرو استفاده کنید.
                    </div>
                @endif

                {{-- جزئیات جلسه --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div style="background:#F7F8F5;border-radius:9px;padding:10px 13px;font-size:12px;">
                        <span style="color:#758078;">مشتری:</span>
                        <b>{{ $reservation->fullName() }}</b>
                    </div>
                    <div style="background:#F7F8F5;border-radius:9px;padding:10px 13px;font-size:12px;">
                        <span style="color:#758078;">موبایل:</span>
                        <b style="direction:ltr;display:inline-block;">{{ FormatHelper::faNum($reservation->mobile) }}</b>
                    </div>
                    <div style="background:#F7F8F5;border-radius:9px;padding:10px 13px;font-size:12px;">
                        <span style="color:#758078;">موضوعات:</span>
                        <b>{{ $reservation->topics->pluck('title_snapshot')->implode('، ') }}</b>
                    </div>
                    <div style="background:#F7F8F5;border-radius:9px;padding:10px 13px;font-size:12px;">
                        <span style="color:#758078;">نوع برگزاری:</span>
                        <b>{{ $reservation->meetingType?->title ?? '—' }}</b>
                    </div>
                    <div style="background:#F7F8F5;border-radius:9px;padding:10px 13px;font-size:12px;">
                        <span style="color:#758078;">تاریخ و ساعت:</span>
                        <b>{{ FormatHelper::faDate($reservation->starts_at) }} — ساعت {{ FormatHelper::faNum($reservation->starts_at->format('H:i')) }}</b>
                    </div>
                    <div style="background:#F7F8F5;border-radius:9px;padding:10px 13px;font-size:12px;">
                        <span style="color:#758078;">مدت:</span>
                        <b>{{ FormatHelper::faNum($reservation->duration_minutes) }} دقیقه</b>
                    </div>
                </div>

                {{-- دستورالعمل نوع برگزاری --}}
                @if($reservation->status === \App\Models\Consultation\ConsultationReservation::STATUS_CONFIRMED || $reservation->status === \App\Models\Consultation\ConsultationReservation::STATUS_PENDING_PAYMENT)
                    <div style="margin-top:16px;background:#E8F1EE;border:1px solid #D5E6DE;border-radius:11px;padding:13px 16px;font-size:12px;line-height:2.1;color:#245F4F;">
                        @if($reservation->meetingType?->key === 'online')
                            <i class="fas fa-link" style="margin-inline-end:6px;"></i> {{ ConsultationSettings::onlineMeetingNote() }}
                        @elseif($reservation->meetingType?->key === 'in_person')
                            <i class="fas fa-location-dot" style="margin-inline-end:6px;"></i> محل برگزاری: {{ ConsultationSettings::address() ?: 'پس از قطعی‌شدن، نشانی برای شما اعلام می‌شود.' }}
                        @else
                            <i class="fas fa-phone-volume" style="margin-inline-end:6px;"></i>
                            {{ ConsultationSettings::phoneCallBy() === 'consultant'
                                ? 'در ساعت مقرر، مشاور با شماره شما تماس می‌گیرد.'
                                : 'در ساعت مقرر، لطفاً با پشتیبانی تماس بگیرید.' }}
                        @endif
                    </div>
                @endif

                {{-- قیمت --}}
                <div style="margin-top:16px;border:1px solid #E6EBE7;border-radius:11px;overflow:hidden;">
                    @php $snapshot = $reservation->pricing_snapshot ?? []; @endphp
                    <div style="display:flex;justify-content:space-between;padding:10px 14px;font-size:12px;border-bottom:1px solid #E6EBE7;">
                        <span style="color:#758078;">هزینه پایه{{ ($snapshot['base_rule'] ?? '') ? ' — '.$snapshot['base_rule'] : '' }}</span>
                        <b>{{ FormatHelper::faMoney($reservation->amount_base) }}</b>
                    </div>
                    @if($reservation->amount_surcharge > 0)
                        @foreach(($snapshot['surcharges'] ?? []) as $surcharge)
                            <div style="display:flex;justify-content:space-between;padding:10px 14px;font-size:12px;border-bottom:1px solid #E6EBE7;">
                                <span style="color:#758078;">{{ $surcharge['title'] }}</span>
                                <b>{{ FormatHelper::faMoney($surcharge['amount']) }}</b>
                            </div>
                        @endforeach
                    @endif
                    @if($reservation->amount_discount > 0)
                        @foreach(($snapshot['discounts'] ?? []) as $discount)
                            <div style="display:flex;justify-content:space-between;padding:10px 14px;font-size:12px;border-bottom:1px solid #E6EBE7;color:#267152;">
                                <span>{{ $discount['title'] }}</span>
                                <b>-{{ FormatHelper::faMoney($discount['amount']) }}</b>
                            </div>
                        @endforeach
                    @endif
                    <div style="display:flex;justify-content:space-between;padding:12px 14px;font-size:13px;background:#123D32;color:#fff;">
                        <span style="color:rgba(255,255,255,.75);">مبلغ نهایی</span>
                        <b>{{ FormatHelper::faMoney($reservation->amount_total) }}</b>
                    </div>
                </div>

                {{-- اکشن‌ها --}}
                <div style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
                    @if($reservation->status === \App\Models\Consultation\ConsultationReservation::STATUS_PENDING_PAYMENT && $reservation->hasPayableOrder())
                        <a href="{{ route('consultation.pay', ['number' => $reservation->reservation_number]) }}"
                           onclick="event.preventDefault(); document.getElementById('kp-pay-form').submit();"
                           style="display:inline-flex;align-items:center;gap:8px;background:#C8A24A;color:#fff;border-radius:10px;padding:11px 22px;font-size:12.5px;font-weight:700;text-decoration:none;">
                            <i class="fas fa-credit-card"></i> تکمیل پرداخت
                        </a>
                        <form id="kp-pay-form" action="{{ route('consultation.pay', ['number' => $reservation->reservation_number]) }}" method="POST" style="display:none;">@csrf</form>
                    @endif
                    <a href="{{ route('consultation.booking') }}"
                       style="display:inline-flex;align-items:center;gap:8px;background:#fff;border:1px solid #E6EBE7;color:#202923;border-radius:10px;padding:11px 22px;font-size:12.5px;font-weight:700;text-decoration:none;">
                        <i class="fas fa-calendar-plus"></i> رزرو جلسه دیگر
                    </a>
                    <a href="{{ route('home') }}"
                       style="display:inline-flex;align-items:center;gap:8px;color:#758078;font-size:12px;text-decoration:none;padding:11px 6px;">
                        بازگشت به سایت
                    </a>
                </div>

                <div style="margin-top:18px;font-size:11px;color:#758078;line-height:2;background:#FDFBF4;border:1px solid #F0E6CC;border-radius:9px;padding:10px 13px;">
                    <i class="fas fa-rotate-left" style="color:#C8A24A;margin-inline-end:4px;"></i> {{ $cancellationPolicy }}
                    <br>
                    <i class="fas fa-clock-rotate-left" style="color:#C8A24A;margin-inline-end:4px;"></i> {{ $reschedulePolicy }}
                </div>
            </div>
        </div>

        {{-- تاریخچه وضعیت --}}
        @if($reservation->statusHistories->isNotEmpty())
            <div style="background:#fff;border:1px solid #E6EBE7;border-radius:14px;overflow:hidden;margin-top:16px;">
                <div style="padding:14px 20px 10px;font-size:13.5px;font-weight:800;">تاریخچه رزرو</div>
                <ul style="list-style:none;margin:0;padding:0 20px 16px;">
                    @foreach($reservation->statusHistories as $history)
                        <li style="display:flex;justify-content:space-between;gap:10px;padding:9px 0;border-bottom:1px dashed #EFF2EF;font-size:11.5px;">
                            <span>{{ $history->fromLabel() }} → <b>{{ $history->toLabel() }}</b>
                                @if($history->note)
                                    <span style="color:#758078;">— {{ \Illuminate\Support\Str::limit($history->note, 70) }}</span>
                                @endif
                            </span>
                            <span style="color:#9AA69D;white-space:nowrap;">{{ FormatHelper::faDateTime($history->created_at) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>
@endsection
