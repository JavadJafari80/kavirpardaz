<!--acc-root-->
<div>
@php use App\Helpers\FormatHelper; @endphp

@include('livewire.account.partials.page-head', [
    'title' => 'کیف پول من',
    'subtitle' => 'موجودی، تاریخچه تراکنش‌ها و شارژ اعتبار حساب کاربری.',
    'actions' => '<a href="'.route('account.wallet.charge').'" class="acc-btn acc-btn--gold"><i class="fas fa-plus"></i> شارژ کیف پول</a>',
])

<section style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px;">
    <div class="acc-card" style="padding:15px 17px;">
        <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;color:#454C59;">
            موجودی قابل استفاده
            <span style="display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:#E8F1EE;color:#245F4F;"><i class="fas fa-wallet"></i></span>
        </div>
        <div style="font-size:22px;font-weight:800;margin-top:8px;color:#042530;">{{ FormatHelper::faMoney($wallet->available_balance) }}</div>
    </div>
    <div class="acc-card" style="padding:15px 17px;">
        <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;color:#454C59;">
            موجودی مسدودشده
            <span style="display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:#F6F0E0;color:#92701F;"><i class="fas fa-lock"></i></span>
        </div>
        <div style="font-size:22px;font-weight:800;margin-top:8px;">{{ FormatHelper::faMoney($wallet->held_balance) }}</div>
    </div>
    <div class="acc-card" style="padding:15px 17px;">
        <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;color:#454C59;">
            مجموع شارژ / بازگشت
            <span style="display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:#EAF5EF;color:#267152;"><i class="fas fa-arrow-down"></i></span>
        </div>
        <div style="font-size:22px;font-weight:800;margin-top:8px;color:#267152;">{{ FormatHelper::faMoney($stats['deposits']) }}</div>
    </div>
    <div class="acc-card" style="padding:15px 17px;">
        <div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;color:#454C59;">
            مجموع پرداخت‌ها
            <span style="display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:#F8EDEC;color:#B84B42;"><i class="fas fa-arrow-up"></i></span>
        </div>
        <div style="font-size:22px;font-weight:800;margin-top:8px;color:#B84B42;">{{ FormatHelper::faMoney($stats['purchases']) }}</div>
    </div>
</section>

<div class="acc-card">
    <div style="display:grid;grid-template-columns:1.2fr 1fr 1fr;gap:10px;padding:14px 18px;border-bottom:1px solid #EFF2EF;">
        <div>
            <label style="display:block;font-size:10.5px;color:#454C59;margin-bottom:5px;">جستجو</label>
            <input type="text" class="acc-input" wire:model.live.debounce.400ms="q" placeholder="جستجو در شرح / شناسه…">
        </div>
        <div>
            <label style="display:block;font-size:10.5px;color:#454C59;margin-bottom:5px;">نوع تراکنش</label>
            <select class="acc-input" wire:model.live="type">
                <option value="">همه</option>
                @foreach($types as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display:block;font-size:10.5px;color:#454C59;margin-bottom:5px;">وضعیت</label>
            <select class="acc-input" wire:model.live="status">
                <option value="">همه</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="acc-table-wrap">
        @if($transactions->isEmpty())
            <div class="acc-empty">
                <i class="fas fa-wallet"></i>
                <span>@if($q !== '' || $type !== '' || $status !== '') تراکنشی با این فیلترها یافت نشد. @else هنوز تراکنشی ثبت نشده است. @endif</span>
                <a href="{{ route('account.wallet.charge') }}" class="acc-btn acc-btn--gold" style="margin-top:4px;"><i class="fas fa-plus"></i> شارژ کیف پول</a>
            </div>
        @else
            <table class="acc-table">
                <thead>
                <tr>
                    <th>زمان</th>
                    <th>نوع</th>
                    <th>مبلغ</th>
                    <th>موجودی بعد</th>
                    <th>وضعیت</th>
                    <th>شرح</th>
                </tr>
                </thead>
                <tbody>
                @foreach($transactions as $tx)
                    @php
                        $statusBadge = [
                            'completed' => 'acc-badge--success',
                            'pending' => 'acc-badge--warning',
                            'failed' => 'acc-badge--danger',
                            'cancelled' => 'acc-badge--neutral',
                        ][$tx->status] ?? 'acc-badge--neutral';
                    @endphp
                    <tr>
                        <td style="white-space:nowrap;">{{ FormatHelper::faDate($tx->completed_at ?? $tx->created_at) }}</td>
                        <td><span class="acc-badge {{ $tx->isCredit() ? 'acc-badge--info' : 'acc-badge--gold' }}">{{ $tx->typeLabel() }}</span></td>
                        <td>
                            <span class="acc-num" style="color:{{ $tx->isCredit() ? '#267152' : '#B84B42' }};">
                                {{ $tx->isCredit() ? '+' : '−' }}{{ FormatHelper::faMoney($tx->amount) }}
                            </span>
                        </td>
                        <td><span class="acc-num">{{ FormatHelper::faMoney($tx->balance_after) }}</span></td>
                        <td><span class="acc-badge {{ $statusBadge }}">{{ $tx->statusLabel() }}</span></td>
                        <td style="font-size:11.5px;color:#454C59;">{{ $tx->description }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="kpa-app-acc-cards md:hidden">
                @foreach($transactions as $tx)
                    @php
                        $statusBadge = [
                            'completed' => 'acc-badge--success',
                            'pending' => 'acc-badge--warning',
                            'failed' => 'acc-badge--danger',
                            'cancelled' => 'acc-badge--neutral',
                        ][$tx->status] ?? 'acc-badge--neutral';
                    @endphp
                    <div class="kpa-app-acc-card">
                        <div class="kpa-app-acc-card__top">
                            <strong>{{ $tx->typeLabel() }}</strong>
                            <span class="acc-badge {{ $statusBadge }}">{{ $tx->statusLabel() }}</span>
                        </div>
                        <div class="kpa-app-acc-card__meta">{{ $tx->description }}</div>
                        <div class="kpa-app-acc-card__foot">
                            <span style="color:{{ $tx->isCredit() ? '#267152' : '#B84B42' }};">
                                {{ $tx->isCredit() ? '+' : '−' }}{{ FormatHelper::faMoney($tx->amount) }}
                            </span>
                            <span class="kpa-app-acc-card__meta">{{ FormatHelper::faDate($tx->completed_at ?? $tx->created_at) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div style="padding:12px 18px;">
        {{ $transactions->links('vendor.pagination.kpa') }}
    </div>
</div>
</div>
