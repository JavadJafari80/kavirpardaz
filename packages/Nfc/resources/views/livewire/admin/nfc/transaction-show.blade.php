@php
    use App\Helpers\FormatHelper;
    $badge = match ($payment->status) {
        'success' => 'badge-kp-success',
        'pending', 'awaiting_verification', 'gateway_error' => 'badge-kp-warning',
        default => 'badge-kp-danger',
    };
@endphp
@section('title', 'جزئیات تراکنش | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.nfc.partials.head', [
        'title' => 'جزئیات تراکنش',
        'subtitle' => $payment->transaction_reference,
        'crumb' => 'جزئیات تراکنش',
        'headerActions' => new \Illuminate\Support\HtmlString(
            '<a href="'.e(route('nfc.admin.transactions')).'" class="btn-kp-ghost btn-kp-sm">بازگشت</a>'
        ),
    ])

    @include('livewire.admin.nfc.partials.flash')

    <div class="kp-panel">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-receipt"></i> اطلاعات پرداخت</div>
                <p class="kp-panel__sub">مبدا: کارت هوشمند NFC</p>
            </div>
            <span class="badge-kp {{ $badge }}">{{ $payment->statusLabel() }}</span>
        </header>
        <div class="kp-panel__body">
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <tbody>
                        <tr><th>دارنده کارت</th><td>{{ $payment->owner_name }}</td></tr>
                        <tr><th>کد کارت</th><td dir="ltr">{{ $payment->card_code }}</td></tr>
                        <tr><th>پرداخت‌کننده</th><td>{{ $payment->payer_name }} — <span dir="ltr">{{ $payment->payer_mobile }}</span></td></tr>
                        <tr><th>مبلغ</th><td class="kp-cell-num">{{ FormatHelper::faMoney($payment->amount) }}</td></tr>
                        <tr><th>مبلغ ارسالی به درگاه</th><td class="kp-cell-num">{{ FormatHelper::faNum($payment->gateway_amount) }} ریال</td></tr>
                        <tr><th>پیگیری</th><td dir="ltr">{{ $payment->tracking_code ?: '—' }}</td></tr>
                        <tr><th>تاریخ ثبت</th><td>{{ fa_datetime($payment->created_at) }}</td></tr>
                        <tr><th>تاریخ پرداخت</th><td>{{ $payment->paid_at ? fa_datetime($payment->paid_at) : '—' }}</td></tr>
                        <tr><th>پیامک پرداخت‌کننده</th><td>{{ $payment->smsStatusLabel($payment->payer_sms_status) }}</td></tr>
                        <tr><th>پیامک دارنده</th><td>{{ $payment->smsStatusLabel($payment->owner_sms_status) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex gap-2 flex-wrap mt-3">
                @if ($payment->status === 'success')
                    <a href="{{ route('nfc.receipt', $payment->receipt_token) }}" target="_blank" rel="noopener" class="btn-kp-ghost">مشاهده رسید</a>
                @endif
                <button type="button" class="btn-kp-ghost" wire:click="resend('payer')">ارسال مجدد پیامک پرداخت‌کننده</button>
                <button type="button" class="btn-kp-ghost" wire:click="resend('owner')">ارسال مجدد پیامک دارنده</button>
                <button type="button" class="btn-kp-primary" wire:click="recheck">بررسی مجدد پرداخت</button>
            </div>
        </div>
    </div>
</div>
