@extends('layouts.public')

@section('title_suffix', '| وضعیت رزرو مشاوره')

@php
    use App\Helpers\FormatHelper;
    use Packages\Consultation\Services\ConsultationSettings;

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
<div class="kpa-page">
    <x-public.ui.page-hero
        eyebrow="وضعیت رزرو"
        title="جزئیات جلسه مشاوره"
        lead="شماره رزرو {{ $reservation->reservation_number }}"
    />

    <div class="kpa-page-wrap pb-16" style="max-width: 760px;">
        <div class="kpa-ui-card overflow-hidden">
            <div class="px-5 py-4 border-b border-brand-dark/10 flex items-center justify-between gap-3 flex-wrap">
                <div>
                    <div class="text-[11px] text-brand-muted">شماره رزرو</div>
                    <div class="text-[15px] font-extrabold text-brand-dark" dir="ltr" style="text-align:right;">{{ $reservation->reservation_number }}</div>
                </div>
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-[11.5px] font-bold" style="{{ $statusStyle }}">
                    <i class="{{ $statusIcon }}"></i> {{ $statusLabel }}
                </span>
            </div>

            <div class="p-5">
                @if (session('errors') && session('errors')->has('payment') || $errors->has('payment'))
                    <x-public.ui.alert type="error" class="mb-4">
                        <i class="fas fa-circle-exclamation mt-0.5"></i>
                        <span>{{ $errors->first('payment') ?? session('errors')->first('payment') }}</span>
                    </x-public.ui.alert>
                @endif

                @if($reservation->status === \Packages\Consultation\Models\ConsultationReservation::STATUS_PENDING_PAYMENT)
                    <x-public.ui.alert type="info" class="mb-4">
                        <i class="fas fa-hourglass-half mt-0.5 text-brand-gold"></i>
                        <span>جلسه شما برای زمان انتخاب‌شده رزرو موقت شده است. پرداخت را تا
                        <b>{{ FormatHelper::faNum(ConsultationSettings::paymentDeadlineMinutes()) }} دقیقه</b> تکمیل کنید؛
                        در غیر این صورت رزرو به‌صورت خودکار آزاد می‌شود.</span>
                    </x-public.ui.alert>
                @elseif($reservation->status === \Packages\Consultation\Models\ConsultationReservation::STATUS_CONFIRMED)
                    <x-public.ui.alert type="success" class="mb-4">
                        <i class="fas fa-circle-check mt-0.5"></i>
                        <span>پرداخت شما با موفقیت انجام شد و جلسه قطعی شد.</span>
                    </x-public.ui.alert>
                @elseif($reservation->status === \Packages\Consultation\Models\ConsultationReservation::STATUS_EXPIRED)
                    <x-public.ui.alert type="error" class="mb-4">
                        <i class="fas fa-clock mt-0.5"></i>
                        <span>مهلت پرداخت این رزرو به پایان رسید. برای رزرو جلسه جدید از صفحه رزرو استفاده کنید.</span>
                    </x-public.ui.alert>
                @endif

                <div class="grid sm:grid-cols-2 gap-2.5">
                    @foreach ([
                        ['مشتری', $reservation->fullName()],
                        ['موبایل', FormatHelper::faNum($reservation->mobile)],
                        ['موضوعات', $reservation->topics->pluck('title_snapshot')->implode('، ')],
                        ['نوع برگزاری', $reservation->meetingType?->title ?? '—'],
                        ['تاریخ و ساعت', FormatHelper::faDate($reservation->starts_at).' — ساعت '.FormatHelper::faNum($reservation->starts_at->format('H:i'))],
                        ['مدت', FormatHelper::faNum($reservation->duration_minutes).' دقیقه'],
                    ] as $row)
                        <div class="rounded-xl bg-brand-bg px-3.5 py-2.5 text-xs">
                            <span class="text-brand-muted">{{ $row[0] }}:</span>
                            <b class="text-brand-dark">{{ $row[1] }}</b>
                        </div>
                    @endforeach
                </div>

                @if($reservation->status === \Packages\Consultation\Models\ConsultationReservation::STATUS_CONFIRMED || $reservation->status === \Packages\Consultation\Models\ConsultationReservation::STATUS_PENDING_PAYMENT)
                    <div class="mt-4 rounded-2xl bg-brand-primary/10 border border-brand-primary/20 px-4 py-3 text-xs leading-loose text-brand-dark">
                        @if($reservation->meetingType?->key === 'online')
                            <i class="fas fa-link text-brand-primary"></i> {{ ConsultationSettings::onlineMeetingNote() }}
                        @elseif($reservation->meetingType?->key === 'in_person')
                            <i class="fas fa-location-dot text-brand-primary"></i> محل برگزاری: {{ ConsultationSettings::address() ?: 'پس از قطعی‌شدن، نشانی برای شما اعلام می‌شود.' }}
                        @else
                            <i class="fas fa-phone-volume text-brand-primary"></i>
                            {{ ConsultationSettings::phoneCallBy() === 'consultant'
                                ? 'در ساعت مقرر، مشاور با شماره شما تماس می‌گیرد.'
                                : 'در ساعت مقرر، لطفاً با پشتیبانی تماس بگیرید.' }}
                        @endif
                    </div>
                @endif

                <div class="mt-4 rounded-2xl border border-brand-dark/10 overflow-hidden">
                    @php $snapshot = $reservation->pricing_snapshot ?? []; @endphp
                    <div class="flex justify-between px-3.5 py-2.5 text-xs border-b border-brand-dark/10">
                        <span class="text-brand-muted">هزینه پایه{{ ($snapshot['base_rule'] ?? '') ? ' — '.$snapshot['base_rule'] : '' }}</span>
                        <b>{{ FormatHelper::faMoney($reservation->amount_base) }}</b>
                    </div>
                    @if($reservation->amount_surcharge > 0)
                        @foreach(($snapshot['surcharges'] ?? []) as $surcharge)
                            <div class="flex justify-between px-3.5 py-2.5 text-xs border-b border-brand-dark/10">
                                <span class="text-brand-muted">{{ $surcharge['title'] }}</span>
                                <b>{{ FormatHelper::faMoney($surcharge['amount']) }}</b>
                            </div>
                        @endforeach
                    @endif
                    @if($reservation->amount_discount > 0)
                        @foreach(($snapshot['discounts'] ?? []) as $discount)
                            <div class="flex justify-between px-3.5 py-2.5 text-xs border-b border-brand-dark/10 text-brand-primary">
                                <span>{{ $discount['title'] }}</span>
                                <b>-{{ FormatHelper::faMoney($discount['amount']) }}</b>
                            </div>
                        @endforeach
                    @endif
                    <div class="flex justify-between px-3.5 py-3 text-[13px] bg-brand-dark text-white">
                        <span class="text-white/75">مبلغ نهایی</span>
                        <b>{{ FormatHelper::faMoney($reservation->amount_total) }}</b>
                    </div>
                </div>

                <div class="mt-5 flex gap-2.5 flex-wrap">
                    @if($reservation->status === \Packages\Consultation\Models\ConsultationReservation::STATUS_PENDING_PAYMENT && $reservation->hasPayableOrder())
                        <x-public.ui.btn href="{{ route('consultation.pay', ['number' => $reservation->reservation_number]) }}" variant="gold"
                           onclick="event.preventDefault(); document.getElementById('kp-pay-form').submit();">
                            <i class="fas fa-credit-card"></i> تکمیل پرداخت
                        </x-public.ui.btn>
                        <form id="kp-pay-form" action="{{ route('consultation.pay', ['number' => $reservation->reservation_number]) }}" method="POST" class="hidden">@csrf</form>
                    @endif
                    <x-public.ui.btn href="{{ route('consultation.booking') }}" variant="outline">
                        <i class="fas fa-calendar-plus"></i> رزرو جلسه دیگر
                    </x-public.ui.btn>
                    <a href="{{ route('home') }}" class="text-xs text-brand-muted px-2 py-3 hover:text-brand-dark">بازگشت به سایت</a>
                </div>

                <div class="mt-5 text-[11px] text-brand-muted leading-loose rounded-xl bg-[#FDFBF4] border border-[#F0E6CC] px-3.5 py-2.5">
                    <i class="fas fa-rotate-left text-brand-gold"></i> {{ $cancellationPolicy }}
                    <br>
                    <i class="fas fa-clock-rotate-left text-brand-gold"></i> {{ $reschedulePolicy }}
                </div>
            </div>
        </div>

        @if($reservation->statusHistories->isNotEmpty())
            <div class="kpa-ui-card overflow-hidden mt-4">
                <div class="px-5 pt-4 pb-2 text-[13.5px] font-extrabold text-brand-dark">تاریخچه رزرو</div>
                <ul class="list-none m-0 px-5 pb-4">
                    @foreach($reservation->statusHistories as $history)
                        <li class="flex justify-between gap-2.5 py-2.5 border-b border-dashed border-brand-dark/10 text-[11.5px] last:border-0">
                            <span>{{ $history->fromLabel() }} → <b>{{ $history->toLabel() }}</b>
                                @if($history->note)
                                    <span class="text-brand-muted">— {{ \Illuminate\Support\Str::limit($history->note, 70) }}</span>
                                @endif
                            </span>
                            <span class="text-brand-muted whitespace-nowrap">{{ FormatHelper::faDateTime($history->created_at) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection
