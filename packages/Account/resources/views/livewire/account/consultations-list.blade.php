<!--acc-root-->
<div>
@php use App\Helpers\FormatHelper; use Packages\Consultation\Models\ConsultationReservation; @endphp

@include('livewire.account.partials.page-head', [
    'title' => 'جلسات مشاوره من',
    'subtitle' => 'همه جلسات شما با وضعیت، موضوعات و عملیات مجاز — قوانین لغو و تغییر زمان از ماژول مشاوره خوانده می‌شود',
    'actions' => '<a href="'.route('consultation.booking').'" class="acc-btn acc-btn--gold"><i class="far fa-calendar-plus"></i> رزرو جلسه جدید</a>',
])

@if (session()->has('account_success'))
    <div class="acc-alert acc-alert--success"><i class="fas fa-circle-check"></i> {{ session('account_success') }}</div>
@endif
@if (session()->has('account_error'))
    <div class="acc-alert acc-alert--error"><i class="fas fa-circle-exclamation"></i> {{ session('account_error') }}</div>
@endif

{{-- اتصال رزرو مهمان --}}
<div class="acc-card" style="margin-bottom:14px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 18px;flex-wrap:wrap;">
        <div style="font-size:12.5px;color:#454C59;display:flex;align-items:center;gap:9px;">
            <i class="fas fa-link" style="color:#93B029;"></i>
            رزروی به‌صورت مهمان ثبت کرده‌اید؟ با شماره رزرو آن را به حساب خود متصل کنید.
        </div>
        <button type="button" wire:click="toggleClaim" class="acc-btn acc-btn--ghost" style="padding:7px 14px;">{{ $showClaim ? 'بستن' : 'اتصال رزرو' }}</button>
    </div>
    @if($showClaim)
        <form wire:submit.prevent="submitClaim" style="display:grid;grid-template-columns:1fr auto;gap:10px;padding:0 18px 16px;">
            <div class="acc-field">
                <input type="text" class="acc-input" wire:model="claim_number" placeholder="شماره رزرو (مثلاً CR-20261115-ABC123)" style="direction:ltr;">
            </div>
            <button type="submit" class="acc-btn acc-btn--primary">اتصال</button>
        </form>
    @endif
    @error('claim') <div style="padding:0 18px 14px;"><p class="acc-error-text">{{ $message }}</p></div> @enderror
</div>

{{-- تب‌ها --}}
<div class="acc-card">
    <div style="display:flex;gap:2px;border-bottom:1px solid #EFF2EF;padding:0 12px;overflow-x:auto;">
        @foreach(['upcoming' => 'آینده', 'pending' => 'در انتظار پرداخت', 'completed' => 'برگزارشده', 'cancelled' => 'لغوشده/منقضی'] as $key => $label)
            <button type="button" wire:click="switchTab('{{ $key }}')"
                    style="border:none;background:none;font-family:inherit;font-size:12.5px;font-weight:700;color:{{ $tab === $key ? '#076E57' : '#454C59' }};padding:13px 15px;cursor:pointer;border-bottom:2px solid {{ $tab === $key ? '#93B029' : 'transparent' }};white-space:nowrap;">
                {{ $label }}
            </button>
        @endforeach
    </div>

        <div style="display:grid;place-items:center;padding:18px;color:#076E57;font-size:12px;"><i class="fas fa-spinner fa-spin" style="margin-inline-end:8px;"></i> در حال بارگذاری…</div>

    @if($reservations->isEmpty())
        <div class="acc-empty">
            <i class="far fa-calendar"></i>
            <span>@if($this->tab === 'upcoming') جلسه آینده‌ای ندارید. @elseif($this->tab === 'pending') جلسه‌ای در انتظار پرداخت ندارید. @elseif($this->tab === 'completed') جلسه برگزارشده‌ای ندارید. @else جلسه لغوشده‌ای ندارید. @endif</span>
            <a href="{{ route('consultation.booking') }}" class="acc-btn acc-btn--gold" style="margin-top:4px;"><i class="far fa-calendar-plus"></i> رزرو جلسه مشاوره</a>
        </div>
    @else
        <div style="padding:12px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;">
            @foreach($reservations as $reservation)
                @php
                    $m = [
                        'pending_payment' => ['acc-badge--warning', 'در انتظار پرداخت', 'fas fa-hourglass-half'],
                        'confirmed' => ['acc-badge--success', 'قطعی‌شده', 'fas fa-circle-check'],
                        'in_progress' => ['acc-badge--info', 'در حال برگزاری', 'fas fa-spinner'],
                        'completed' => ['acc-badge--info', 'برگزارشده', 'fas fa-circle-check'],
                        'cancelled' => ['acc-badge--danger', 'لغوشده', 'fas fa-ban'],
                        'expired' => ['acc-badge--neutral', 'منقضی', 'fas fa-clock'],
                        'no_show' => ['acc-badge--danger', 'عدم حضور', 'fas fa-user-slash'],
                        'refunded' => ['acc-badge--neutral', 'بازپرداخت', 'fas fa-rotate-left'],
                    ];
                    [$badge, $label, $bIcon] = $m[$reservation->status] ?? ['acc-badge--neutral', $reservation->status, 'fas fa-circle-question'];
                @endphp
                <div class="acc-card" style="padding:14px 16px;border-radius:11px;">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
                        <a href="{{ route('account.consultations.show', $reservation) }}" class="acc-link" style="font-size:11.5px;direction:ltr;display:inline-block;">{{ $reservation->reservation_number }}</a>
                        <span class="acc-badge {{ $badge }}"><i class="{{ $bIcon }}" style="font-size:9px;"></i> {{ $label }}</span>
                    </div>
                    <div style="font-size:12px;font-weight:700;margin-top:9px;line-height:1.9;">{{ $reservation->topics->pluck('title_snapshot')->implode('، ') ?: 'جلسه مشاوره' }}</div>
                    <div style="font-size:11px;color:#454C59;margin-top:5px;line-height:2;">
                        {{ FormatHelper::faDate($reservation->starts_at) }} — {{ FormatHelper::faNum($reservation->starts_at->format('H:i')) }} تا {{ FormatHelper::faNum($reservation->ends_at->format('H:i')) }}
                        <br>{{ $reservation->meetingType?->title }} · {{ FormatHelper::faNum($reservation->duration_minutes) }} دقیقه
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:9px;padding-top:9px;border-top:1px dashed #EFF2EF;">
                        <span class="acc-num" style="font-size:11px;">{{ FormatHelper::faMoney($reservation->amount_total) }}</span>
                        <div style="display:flex;gap:6px;">
                            @if($reservation->status === ConsultationReservation::STATUS_PENDING_PAYMENT && $reservation->hasPayableOrder())
                                <a href="{{ route('consultation.status', ['number' => $reservation->reservation_number]) }}" class="acc-btn acc-btn--gold" style="padding:6px 12px;font-size:10.5px;">تکمیل پرداخت</a>
                            @endif
                            @if($reservation->status === ConsultationReservation::STATUS_CONFIRMED && $reservation->starts_at->gt(now()))
                                <button type="button" wire:click="cancel({{ $reservation->id }})" wire:confirm="آیا از لغو این جلسه مطمئن هستید؟" class="acc-btn acc-btn--ghost" style="padding:6px 12px;font-size:10.5px;color:#AD443C;">لغو جلسه</button>
                            @endif
                            <a href="{{ route('account.consultations.show', $reservation) }}" class="acc-icon-btn"><i class="far fa-eye"></i></a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div style="padding:4px 14px 12px;">
            {{ $reservations->links('vendor.pagination.kpa') }}
        </div>
    @endif

    <div style="padding:10px 18px 14px;border-top:1px solid #EFF2EF;font-size:11px;color:#454C59;line-height:2;background:#FDFBF4;">
        <i class="fas fa-rotate-left" style="color:#93B029;margin-inline-end:4px;"></i> {{ $cancellationPolicy }}
        <br><i class="fas fa-clock-rotate-left" style="color:#93B029;margin-inline-end:4px;"></i> {{ $reschedulePolicy }}
    </div>
</div>

<style>
    @media (max-width: 767px) {
        [style*="grid-template-columns:repeat(2,minmax(0,1fr))"] { grid-template-columns:1fr !important; }
    }
</style>

</div>
