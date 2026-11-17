<!--acc-root-->
<div>
@php use App\Helpers\FormatHelper; @endphp

@include('livewire.account.partials.page-head', [
    'title' => 'پیش‌فاکتورها',
    'subtitle' => 'پیش‌فاکتورهای صادرشده برای شما با وضعیت اعتبار و امکان تبدیل به سفارش',
])

<div class="acc-card">
    <div class="acc-table-wrap">
        @if($quotes->isEmpty())
            <div class="acc-empty">
                <i class="far fa-file-lines"></i>
                <span>پیش‌فاکتوری برای حساب شما صادر نشده است.</span>
            </div>
        @else
            <table class="acc-table">
                <thead>
                <tr><th>شماره پیش‌فاکتور</th><th>مبلغ کل</th><th>تاریخ صدور</th><th>اعتبار تا</th><th>وضعیت</th><th></th></tr>
                </thead>
                <tbody>
                @foreach($quotes as $quote)
                    @php
                        $badgeMap = [
                            'draft' => 'acc-badge--neutral', 'pending_approval' => 'acc-badge--warning',
                            'sent' => 'acc-badge--info', 'viewed' => 'acc-badge--info',
                            'accepted' => 'acc-badge--success', 'rejected' => 'acc-badge--danger',
                            'expired' => 'acc-badge--neutral', 'converted' => 'acc-badge--success',
                        ];
                        $expired = $quote->valid_until && $quote->valid_until->isPast() && ! in_array($quote->status, ['converted', 'accepted']);
                    @endphp
                    <tr>
                        <td><a href="{{ route('account.invoices.show', $quote) }}" class="acc-link" style="direction:ltr;display:inline-block;font-size:11.5px;">{{ $quote->quote_number }}</a></td>
                        <td><span class="acc-num">{{ FormatHelper::faMoney($quote->total_amount) }}</span></td>
                        <td style="white-space:nowrap;">{{ FormatHelper::faDate($quote->created_at) }}</td>
                        <td style="white-space:nowrap;">{{ $quote->valid_until ? FormatHelper::faDate($quote->valid_until) : '—' }} @if($expired)<span class="acc-badge acc-badge--danger" style="margin-inline-start:5px;">منقضی</span>@endif</td>
                        <td><span class="acc-badge {{ $badgeMap[$quote->status] ?? 'acc-badge--neutral' }}">{{ $statuses[$quote->status] ?? $quote->status }}</span></td>
                        <td>
                            <div style="display:flex;gap:6px;">
                                <a href="{{ route('account.invoices.show', $quote) }}" class="acc-icon-btn" title="جزئیات"><i class="far fa-eye"></i></a>
                                <a href="{{ route('account.invoices.pdf', $quote).'?print=1' }}" target="_blank" class="acc-icon-btn" title="نسخه قابل چاپ"><i class="fas fa-print"></i></a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div style="padding:12px 18px;">
        {{ $quotes->links('vendor.pagination.kpa') }}
    </div>
</div>

</div>
