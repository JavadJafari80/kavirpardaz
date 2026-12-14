@extends('layouts.public')

@section('title_suffix', ' - نتیجه پرداخت')

@section('content')
    @php
        $state = $order->isFullyPaid() ? 'success' : ($lastPayment?->status === 'cancelled' ? 'cancelled' : ($lastPayment?->status === 'failed' || $order->payment_status === 'failed' ? 'failed' : 'pending'));
    @endphp

    <div class="kpa-page">
        <x-public.ui.page-hero
            eyebrow="نتیجه تراکنش"
            title="نتیجه پرداخت"
            lead="وضعیت پرداخت سفارش {{ $order->order_number }} در ادامه آمده است."
        />

        <div class="kpa-page-wrap pb-16">
            <div class="kpa-pr kpa-ui-card max-w-[640px] mx-auto mt-2" dir="rtl">
                <style>
                    .kpa-pr {
                        overflow: hidden;
                        font-family: var(--kpa-font, 'SG Kara', sans-serif);
                    }

                    .kpa-pr-state {
                        padding: 2rem 1.4rem 1.6rem;
                        text-align: center;
                        color: #fff;
                    }

                    .kpa-pr-state.is-success {
                        background: linear-gradient(135deg, #042530, #076E57);
                    }

                    .kpa-pr-state.is-failed {
                        background: linear-gradient(135deg, #7f1d1d, #B3261E);
                    }

                    .kpa-pr-state.is-cancelled {
                        background: linear-gradient(135deg, #7c4a03, #a16207);
                    }

                    .kpa-pr-state.is-pending {
                        background: linear-gradient(135deg, #3f4a45, #5b6b62);
                    }

                    .kpa-pr-state i {
                        font-size: 2.2rem;
                        margin-bottom: 0.7rem;
                    }

                    .kpa-pr-state h1 {
                        font-size: 1.15rem;
                        font-weight: 800;
                        margin: 0 0 0.4rem;
                    }

                    .kpa-pr-state p {
                        font-size: 0.85rem;
                        opacity: .92;
                        line-height: 1.9;
                        margin: 0;
                    }

                    .kpa-pr-body {
                        padding: 1.3rem 1.4rem;
                    }

                    .kpa-pr-line {
                        display: flex;
                        justify-content: space-between;
                        gap: 0.6rem;
                        padding: 0.45rem 0;
                        font-size: 0.85rem;
                        color: #454C59;
                        border-bottom: 1px dashed #E5E9E4;
                    }

                    .kpa-pr-line:last-child {
                        border-bottom: none;
                    }

                    .kpa-pr-line strong {
                        color: #13141C;
                        direction: ltr;
                    }

                    .kpa-pr-line strong small {
                        direction: rtl;
                        display: inline-block;
                    }

                    .kpa-pr-actions {
                        padding: 0 1.4rem 1.4rem;
                        display: flex;
                        flex-direction: column;
                        gap: 0.6rem;
                    }
                </style>

                <div class="kpa-pr-state is-{{ $state }}">
                    <i class="fas {{ $state === 'success' ? 'fa-circle-check' : ($state === 'failed' ? 'fa-circle-xmark' : ($state === 'cancelled' ? 'fa-circle-minus' : 'fa-hourglass-half')) }}"></i>
                    <h1>
                        @if ($state === 'success')
                            پرداخت با موفقیت انجام شد
                        @elseif ($state === 'failed')
                            پرداخت ناموفق بود
                        @elseif ($state === 'cancelled')
                            پرداخت لغو شد
                        @else
                            سفارش در انتظار پرداخت است
                        @endif
                    </h1>
                    <p>
                        @if ($state === 'success')
                            از اعتماد شما سپاسگزاریم. مشخصات سفارش و رسید پرداخت در ادامه آمده است.
                        @elseif ($state === 'failed')
                            {{ $lastPayment?->gateway_response && ! str_starts_with((string) $lastPayment->gateway_response, '{') && ! str_starts_with((string) $lastPayment->gateway_response, '[') ? $lastPayment->gateway_response : 'پرداخت با موفقیت همراه نبود. می‌توانید مجدداً تلاش کنید.' }}
                        @elseif ($state === 'cancelled')
                            شما پرداخت را در صفحه بانک لغو کردید؛ سفارش باقی مانده و می‌توانید مجدداً پرداخت کنید.
                        @else
                            سفارش شما ثبت شده و در انتظار پرداخت است.
                        @endif
                    </p>
                </div>

                <div class="kpa-pr-body">
                    <div class="kpa-pr-line"><span>شماره سفارش</span><strong dir="ltr">{{ $order->order_number }}</strong></div>
                    <div class="kpa-pr-line"><span>کد پیگیری سفارش</span><strong dir="ltr">{{ $order->tracking_code }}</strong></div>
                    @if ($state === 'success')
                        <div class="kpa-pr-line"><span>شماره پیگیری بانکی</span><strong dir="ltr">{{ $lastPayment?->gateway_transaction_id ?? $lastPayment?->transaction_reference }}</strong></div>
                        <div class="kpa-pr-line"><span>مبلغ پرداخت‌شده</span><strong>{{ number_format((float) $order->paid_amount, 0) }} <small>{{ $order->getCurrency() }}</small></strong></div>
                        <div class="kpa-pr-line"><span>زمان پرداخت</span><strong dir="ltr">{{ fa_datetime($order->paid_at) }}</strong></div>
                    @else
                        <div class="kpa-pr-line"><span>مبلغ قابل پرداخت</span><strong>{{ number_format((float) $order->total_amount, 0) }} <small>{{ $order->getCurrency() }}</small></strong></div>
                        @if ($lastPayment)
                            <div class="kpa-pr-line"><span>وضعیت آخرین تلاش پرداخت</span><strong>{{ $lastPayment->getStatusLabel() }}</strong></div>
                        @endif
                    @endif
                </div>

                <div class="kpa-pr-actions">
                    @if ($state === 'success')
                        <x-public.ui.btn :href="route('checkout.receipt', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code])" variant="gold" class="w-full" target="_blank">
                            <i class="fas fa-print"></i> مشاهده و چاپ رسید پرداخت
                        </x-public.ui.btn>
                        @if (($order->snapshot['kind'] ?? null) === 'education' && \Illuminate\Support\Facades\Route::has('education.account'))
                            <x-public.ui.btn :href="route('education.account')" variant="primary" class="w-full">
                                <i class="fas fa-graduation-cap"></i> رفتن به آموزش‌های من
                            </x-public.ui.btn>
                        @endif
                    @elseif ($order->isPayable())
                        <x-public.ui.btn :href="route('checkout.payment', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code])" variant="gold" class="w-full">
                            <i class="fas fa-credit-card"></i> تلاش مجدد برای پرداخت
                        </x-public.ui.btn>
                    @endif
                    @auth
                        <x-public.ui.btn :href="route('account.orders')" variant="primary" class="w-full">سفارش‌های من</x-public.ui.btn>
                    @endauth
                    <x-public.ui.btn href="javascript:history.back()" variant="outline" class="w-full">بازگشت</x-public.ui.btn>
                </div>
            </div>
        </div>
    </div>
@endsection