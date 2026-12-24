@php use App\Helpers\FormatHelper; @endphp

<div>
@include('livewire.account.partials.page-head', [
    'title' => $card->admin_title,
    'subtitle' => $card->fullName().' · '.$card->code,
    'actions' => '<a href="'.e($card->publicUrl()).'" target="_blank" rel="noopener" class="acc-btn acc-btn--ghost">مشاهده کارت</a>'
        .'<a href="'.e(route('nfc.qr.download', $card->slug)).'" class="acc-btn acc-btn--primary">دانلود QR</a>',
])

<div class="acc-card" style="margin-bottom:14px;">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;padding:18px;">
        <div>
            <div style="font-size:10.5px;color:#454C59;margin-bottom:4px;">بازدید</div>
            <strong>{{ FormatHelper::faNum($card->visits_count) }}</strong>
        </div>
        <div>
            <div style="font-size:10.5px;color:#454C59;margin-bottom:4px;">جمع پرداخت موفق</div>
            <strong>{{ FormatHelper::faMoney($successSum) }}</strong>
        </div>
        <div>
            <div style="font-size:10.5px;color:#454C59;margin-bottom:4px;">لینک عمومی</div>
            <a class="acc-link" href="{{ $card->publicUrl() }}" target="_blank" rel="noopener" dir="ltr">{{ $card->publicUrl() }}</a>
        </div>
    </div>
</div>

<div class="acc-card">
    @if ($payments->isEmpty())
        <div class="acc-empty">
            <i class="far fa-credit-card"></i>
            <span>هنوز تراکنشی برای این کارت ثبت نشده است.</span>
        </div>
    @else
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>پرداخت‌کننده</th>
                        <th>مبلغ</th>
                        <th>وضعیت</th>
                        <th>تاریخ</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>
                                {{ $payment->payer_name }}
                                <div dir="ltr">{{ $payment->payer_mobile }}</div>
                            </td>
                            <td>{{ FormatHelper::faMoney($payment->amount) }}</td>
                            <td>{{ $payment->statusLabel() }}</td>
                            <td>{{ $payment->paid_at ? fa_datetime($payment->paid_at) : fa_datetime($payment->created_at) }}</td>
                            <td>
                                @if ($payment->status === 'success')
                                    <a class="acc-link" href="{{ route('nfc.receipt', $payment->receipt_token) }}" target="_blank" rel="noopener">رسید</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
</div>
