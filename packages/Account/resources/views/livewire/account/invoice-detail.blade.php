<!--acc-root-->
<div>
@php
    use App\Helpers\FormatHelper;
    $headActions = '<a href="'.route('account.invoices').'" class="acc-btn acc-btn--ghost"><i class="fas fa-arrow-right"></i> بازگشت</a>'
        .'<a href="'.route('account.invoices.pdf', $quote).'?print=1" target="_blank" class="acc-btn acc-btn--ghost"><i class="fas fa-print"></i> نسخه چاپی</a>';
    if ($quote->isConvertible()) {
        $headActions .= '<button type="button" wire:click="convertAndPay" class="acc-btn acc-btn--gold"><i class="fas fa-arrow-left"></i> تبدیل به سفارش و پرداخت</button>';
    }
@endphp

@include('livewire.account.partials.page-head', [
    'title' => 'پیش‌فاکتور '.$quote->quote_number,
    'subtitle' => 'صادرشده در '.FormatHelper::faDate($quote->created_at).($quote->valid_until ? ' — اعتبار تا '.FormatHelper::faDate($quote->valid_until) : ''),
    'actions' => $headActions,
])

@if (session()->has('account_success'))
    <div class="acc-alert acc-alert--success"><i class="fas fa-circle-check"></i> {{ session('account_success') }}</div>
@endif
@if (session()->has('account_error'))
    <div class="acc-alert acc-alert--error"><i class="fas fa-circle-exclamation"></i> {{ session('account_error') }}</div>
@endif

<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:14px;">

    <div class="acc-card">
        <div style="padding:14px 18px 8px;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="fas fa-list" style="color:#076E57;"></i> اقلام پیش‌فاکتور</div>
        <div class="acc-table-wrap" style="padding:0 0 6px;">
            <table class="acc-table">
                <thead><tr><th>شرح</th><th>تعداد</th><th>قیمت واحد</th><th>تخفیف %</th><th>مبلغ تخفیف</th><th>جمع</th></tr></thead>
                <tbody>
                @forelse($quote->items as $item)
                    <tr>
                        <td><span style="font-size:12px;font-weight:600;">{{ $item->product_name_snapshot ?? $item->description_snapshot ?? $item->title_snapshot ?? ($item->product?->name ?? '—') }}</span></td>
                        <td>{{ FormatHelper::faNum($item->quantity) }}</td>
                        <td><span class="acc-num">{{ FormatHelper::faMoney($item->unit_price) }}</span></td>
                        <td>{{ FormatHelper::faNum((int) ($item->discount_percent ?? 0)) }}٪</td>
                        <td><span class="acc-num">{{ FormatHelper::faMoney($item->discount_amount ?? 0) }}</span></td>
                        <td><span class="acc-num">{{ FormatHelper::faMoney($item->line_total) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:#454C59;">ردیفی ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($quote->terms)
            <div style="padding:6px 18px 14px;font-size:11.5px;color:#454C59;line-height:2;">
                <b style="color:#13141C;">شرایط:</b> {{ $quote->terms }}
            </div>
        @endif
    </div>

    <div style="display:flex;flex-direction:column;gap:14px;">
        <div class="acc-card" style="padding:16px 18px;">
            <div style="display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:12px;color:#454C59;">وضعیت</span>
                <span class="acc-badge {{ ['accepted' => 'acc-badge--success', 'sent' => 'acc-badge--info', 'viewed' => 'acc-badge--info', 'rejected' => 'acc-badge--danger', 'expired' => 'acc-badge--neutral', 'converted' => 'acc-badge--success', 'draft' => 'acc-badge--neutral', 'pending_approval' => 'acc-badge--warning'][$quote->status] ?? 'acc-badge--neutral' }}">{{ $statuses[$quote->status] ?? $quote->status }}</span>
            </div>
            <div style="font-size:11px;color:#454C59;margin-top:10px;line-height:2;">
                تبدیل به سفارش فقط برای پیش‌فاکتورهای <b>پذیرفته‌شده</b> امکان‌پذیر است.
            </div>
        </div>

        <div class="acc-card" style="padding:16px 18px;">
            <div style="font-size:13px;font-weight:800;margin-bottom:10px;display:flex;align-items:center;gap:8px;"><i class="fas fa-receipt" style="color:#076E57;"></i> خلاصه قیمت</div>
            <div style="display:flex;justify-content:space-between;padding:7px 0;font-size:12px;"><span style="color:#454C59;">جمع اقلام</span><span class="acc-num">{{ FormatHelper::faMoney($quote->subtotal) }}</span></div>
            <div style="display:flex;justify-content:space-between;padding:7px 0;font-size:12px;"><span style="color:#454C59;">تخفیف</span><span class="acc-num">-{{ FormatHelper::faMoney($quote->discount_amount) }}</span></div>
            <div style="display:flex;justify-content:space-between;padding:7px 0;font-size:12px;"><span style="color:#454C59;">مالیات</span><span class="acc-num">{{ FormatHelper::faMoney($quote->tax_amount) }}</span></div>
            <div style="display:flex;justify-content:space-between;padding:10px 12px;margin-top:8px;background:#042530;color:#fff;border-radius:9px;font-size:13px;">
                <span style="color:rgba(255,255,255,.75);">مبلغ کل</span><b class="acc-num">{{ FormatHelper::faMoney($quote->total_amount) }}</b>
            </div>
        </div>
    </div>
</div>

<style>
    @media (max-width: 991.98px) {
        [style*="grid-template-columns:1.4fr 1fr"] { grid-template-columns:1fr !important; }
    }
</style>

</div>
