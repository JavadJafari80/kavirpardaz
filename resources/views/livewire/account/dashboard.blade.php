<!--acc-root-->
<div>
@php use App\Helpers\FormatHelper; use App\Models\Consultation\ConsultationReservation; @endphp

@include('livewire.account.partials.page-head', [
    'title' => 'سلام '.(\Illuminate\Support\Str::of($userName)->explode(' ')->first() ?? '').' 👋',
    'subtitle' => 'خوش آمدید به پنل کاربری شما — همه سفارش‌ها، پرداخت‌ها و جلسات مشاوره در یک نگاه.',
    'actions' => '<a href="'.route('home').'" class="acc-btn acc-btn--ghost"><i class="fas fa-store"></i> مشاهده محصولات</a>
                  <a href="'.route('consultation.booking').'" class="acc-btn acc-btn--gold"><i class="far fa-calendar-plus"></i> رزرو جلسه مشاوره</a>',
])

{{-- موجودی کیف پول --}}
<a href="{{ route('account.wallet') }}" class="acc-card" style="display:flex;align-items:center;justify-content:space-between;gap:14px;padding:15px 17px;margin-bottom:14px;text-decoration:none;color:inherit;">
    <div style="flex:1;min-width:0;">
        <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;color:#758078;">
            موجودی کیف پول
            <span style="display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:#E8F1EE;color:#245F4F;"><i class="fas fa-wallet"></i></span>
        </div>
        <div style="font-size:22px;font-weight:800;margin-top:8px;color:#123D32;">{{ FormatHelper::faMoney($wallet->available_balance) }}</div>
        @if(bccomp((string) $wallet->held_balance, '0', 2) > 0)
            <div style="font-size:10.5px;color:#92701F;margin-top:4px;">مسدودشده: {{ FormatHelper::faMoney($wallet->held_balance) }}</div>
        @endif
    </div>
    <span class="acc-btn acc-btn--gold" style="pointer-events:none;flex-shrink:0;"><i class="fas fa-plus"></i> شارژ / تاریخچه</span>
</a>

{{-- کارت‌های آماری --}}
<section style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px;">
    <a href="{{ route('account.orders') }}" class="acc-card" style="padding:15px 17px;text-decoration:none;color:inherit;">
        <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;color:#758078;">سفارش‌های من<span style="display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:#E8F1EE;color:#245F4F;"><i class="fas fa-cart-shopping"></i></span></div>
        <div style="font-size:22px;font-weight:800;margin-top:8px;">{{ FormatHelper::faNum($stats['orders']) }}</div>
    </a>
    <a href="{{ route('account.consultations') }}" class="acc-card" style="padding:15px 17px;text-decoration:none;color:inherit;">
        <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;color:#758078;">جلسات مشاوره<span style="display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:#F6F0E0;color:#92701F;"><i class="far fa-calendar-check"></i></span></div>
        <div style="font-size:22px;font-weight:800;margin-top:8px;">{{ FormatHelper::faNum($stats['consultations']) }}</div>
    </a>
    <a href="{{ route('account.payments') }}" class="acc-card" style="padding:15px 17px;text-decoration:none;color:inherit;">
        <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;color:#758078;">پرداخت‌های موفق<span style="display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:#EAF5EF;color:#267152;"><i class="fas fa-circle-check"></i></span></div>
        <div style="font-size:22px;font-weight:800;margin-top:8px;">{{ FormatHelper::faNum($stats['payments']) }}</div>
    </a>
    <a href="{{ route('account.consultations') }}" class="acc-card" style="padding:15px 17px;text-decoration:none;color:inherit;">
        <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;color:#758078;">جلسات آینده<span style="display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:#EDF3F0;color:#1D5948;"><i class="far fa-clock"></i></span></div>
        <div style="font-size:22px;font-weight:800;margin-top:8px;">{{ FormatHelper::faNum($stats['upcoming']) }}</div>
    </a>
</section>

<div style="display:grid;grid-template-columns:1.3fr 1fr;gap:14px;">

    {{-- سفارش‌های اخیر --}}
    <div class="acc-card">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px 10px;">
            <div style="font-size:13.5px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="fas fa-cart-shopping" style="color:#1D5948;"></i> سفارش‌های اخیر</div>
            <a href="{{ route('account.orders') }}" class="acc-link" style="font-size:11px;">همه سفارش‌ها</a>
        </div>
        @if($recentOrders->isEmpty())
            <div class="acc-empty">
                <i class="fas fa-cart-shopping"></i>
                <span>هنوز سفارشی ثبت نکرده‌اید.</span>
                <a href="{{ route('home') }}" class="acc-btn acc-btn--primary" style="margin-top:4px;"><i class="fas fa-store"></i> مشاهده محصولات</a>
            </div>
        @else
            <div style="padding:0 12px 12px;display:flex;flex-direction:column;gap:8px;">
                @foreach($recentOrders as $order)
                    <a href="{{ route('account.orders.show', $order) }}" style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #EFF2EF;border-radius:10px;text-decoration:none;color:inherit;">
                        <span style="flex:1;min-width:0;">
                            <span class="acc-link" style="font-size:12px;direction:ltr;display:inline-block;">{{ $order->order_number }}</span>
                            <span style="display:block;font-size:10.5px;color:#758078;margin-top:2px;">{{ \Illuminate\Support\Str::limit($order->items->pluck('product_name_snapshot')->implode('، '), 40) ?: '—' }} · {{ FormatHelper::faDate($order->created_at) }}</span>
                        </span>
                        <span class="acc-num" style="font-size:11.5px;">{{ FormatHelper::faMoney($order->total_amount) }}</span>
                        <span class="acc-badge {{ ['pending_payment' => 'acc-badge--warning', 'paid' => 'acc-badge--success', 'processing' => 'acc-badge--info', 'completed' => 'acc-badge--success', 'cancelled' => 'acc-badge--danger', 'refunded' => 'acc-badge--neutral'][$order->status] ?? 'acc-badge--neutral' }}">{{ \App\Models\Order::STATUSES[$order->status] ?? $order->status }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- جلسات مشاوره آینده --}}
    <div class="acc-card">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px 10px;">
            <div style="font-size:13.5px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="far fa-calendar-check" style="color:#C8A24A;"></i> جلسات مشاوره آینده</div>
            <a href="{{ route('account.consultations') }}" class="acc-link" style="font-size:11px;">همه جلسات</a>
        </div>
        @if($upcomingSessions->isEmpty())
            <div class="acc-empty">
                <i class="far fa-calendar"></i>
                <span>هنوز جلسه مشاوره‌ای رزرو نکرده‌اید.</span>
                <a href="{{ route('consultation.booking') }}" class="acc-btn acc-btn--gold" style="margin-top:4px;"><i class="far fa-calendar-plus"></i> رزرو جلسه مشاوره</a>
            </div>
        @else
            <div style="padding:0 12px 12px;display:flex;flex-direction:column;gap:8px;">
                @foreach($upcomingSessions as $session)
                    <a href="{{ route('account.consultations.show', $session) }}" style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #EFF2EF;border-radius:10px;text-decoration:none;color:inherit;">
                        <span style="display:grid;place-items:center;width:34px;height:34px;flex:0 0 34px;border-radius:9px;background:{{ $session->status === ConsultationReservation::STATUS_CONFIRMED ? '#EAF5EF' : '#FAF0DF' }};color:{{ $session->status === ConsultationReservation::STATUS_CONFIRMED ? '#267152' : '#9A651D' }};font-size:12px;"><i class="{{ $session->status === ConsultationReservation::STATUS_CONFIRMED ? 'far fa-calendar-check' : 'fas fa-hourglass-half' }}"></i></span>
                        <span style="flex:1;min-width:0;">
                            <span style="font-size:12px;font-weight:700;">{{ $session->topics->pluck('title_snapshot')->implode('، ') ?: 'جلسه مشاوره' }}</span>
                            <span style="display:block;font-size:10.5px;color:#758078;margin-top:2px;">{{ FormatHelper::faDate($session->starts_at) }} — ساعت {{ FormatHelper::faNum($session->starts_at->format('H:i')) }} · {{ $session->meetingType?->title }}</span>
                        </span>
                        <i class="fas fa-chevron-left" style="font-size:10px;color:#B9C4BC;"></i>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- آخرین پرداخت‌ها --}}
<div class="acc-card" style="margin-top:14px;">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px 10px;">
        <div style="font-size:13.5px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="fas fa-credit-card" style="color:#1D5948;"></i> آخرین پرداخت‌ها</div>
        <a href="{{ route('account.payments') }}" class="acc-link" style="font-size:11px;">همه پرداخت‌ها</a>
    </div>
    @if($recentPayments->isEmpty())
        <div class="acc-empty"><i class="far fa-credit-card"></i><span>تراکنشی ثبت نشده است.</span></div>
    @else
        <div class="acc-table-wrap" style="padding:0 0 8px;">
            <table class="acc-table">
                <thead><tr><th>شماره تراکنش</th><th>مبلغ</th><th>تاریخ</th><th>وضعیت</th><th>سفارش</th></tr></thead>
                <tbody>
                @foreach($recentPayments as $payment)
                    <tr>
                        <td style="direction:ltr;text-align:right;font-size:11px;color:#758078;">{{ $payment->transaction_reference }}</td>
                        <td><span class="acc-num">{{ FormatHelper::faMoney($payment->amount) }}</span></td>
                        <td style="white-space:nowrap;">{{ FormatHelper::faDate($payment->created_at) }}</td>
                        <td><span class="acc-badge {{ ['success' => 'acc-badge--success', 'failed' => 'acc-badge--danger', 'pending' => 'acc-badge--warning', 'cancelled' => 'acc-badge--neutral', 'refunded' => 'acc-badge--neutral'][$payment->status] ?? 'acc-badge--neutral' }}">{{ \App\Models\Payment::STATUSES[$payment->status] ?? $payment->status }}</span></td>
                        <td style="direction:ltr;text-align:right;">@if($payment->order)<a href="{{ route('account.orders.show', $payment->order) }}" class="acc-link" style="font-size:11px;">{{ $payment->order->order_number }}</a>@else — @endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<style>
    @media (max-width: 991.98px) {
        [style*="grid-template-columns:repeat(4,minmax(0,1fr))"] { grid-template-columns:repeat(2,minmax(0,1fr)) !important; }
        [style*="grid-template-columns:1.3fr 1fr"] { grid-template-columns:1fr !important; }
    }
</style>

</div>
