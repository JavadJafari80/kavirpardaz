@extends('layouts.public')

@section('title_suffix', ' - نتیجه پرداخت')

@section('content')
    <div class="kpa-container kpa-section">
        <div class="kpa-pr" dir="rtl">
            <style>
                .kpa-pr {
                    max-width: 640px;
                    margin: 2rem auto 0;
                    background: #fff;
                    border: 1px solid var(--kpa-border, #E5E9E4);
                    border-radius: 1rem;
                    overflow: hidden;
                    font-family: var(--kpa-font, 'Vazirmatn', sans-serif);
                }

                .kpa-pr-state {
                    padding: 2rem 1.4rem 1.6rem;
                    text-align: center;
                    color: #fff;
                }

                .kpa-pr-state.is-success {
                    background: linear-gradient(135deg, #123D32, #1D5948);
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
                    margin-bottom: 0.4rem;
                }

                .kpa-pr-state p {
                    font-size: 0.85rem;
                    opacity: .92;
                    line-height: 1.9;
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
                    color: var(--kpa-muted, #758078);
                    border-bottom: 1px dashed var(--kpa-border, #E5E9E4);
                }

                .kpa-pr-line:last-child {
                    border-bottom: none;
                }

                .kpa-pr-line strong {
                    color: var(--kpa-text, #202923);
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

                .kpa-pr-btn {
                    display: block;
                    text-align: center;
                    padding: 0.8rem 1rem;
                    border-radius: 0.7rem;
                    font-weight: 800;
                    font-size: 0.9rem;
                    text-decoration: none;
                }

                .kpa-pr-btn--primary {
                    background: var(--kpa-green, #1D5948);
                    color: #fff;
                }

                .kpa-pr-btn--primary:hover {
                    background: var(--kpa-green-dark, #123D32);
                    color: #fff;
                }

                .kpa-pr-btn--gold {
                    background: var(--kpa-gold, #C8A24A);
                    color: #fff;
                }

                .kpa-pr-btn--gold:hover {
                    background: var(--kpa-gold-deep, #8A6B2E);
                    color: #fff;
                }

                .kpa-pr-btn--outline {
                    background: #fff;
                    border: 1px solid var(--kpa-green, #1D5948);
                    color: var(--kpa-green-dark, #123D32);
                }
            </style>

            @php
                $state = $order->isFullyPaid() ? 'success' : ($lastPayment?->status === 'cancelled' ? 'cancelled' : ($lastPayment?->status === 'failed' || $order->payment_status === 'failed' ? 'failed' : 'pending'));
            @endphp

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
                    <div class="kpa-pr-line"><span>زمان پرداخت</span><strong dir="ltr">{{ $order->paid_at?->format('Y-m-d H:i') }}</strong></div>
                @else
                    <div class="kpa-pr-line"><span>مبلغ قابل پرداخت</span><strong>{{ number_format((float) $order->total_amount, 0) }} <small>{{ $order->getCurrency() }}</small></strong></div>
                    @if ($lastPayment)
                        <div class="kpa-pr-line"><span>وضعیت آخرین تلاش پرداخت</span><strong>{{ $lastPayment->getStatusLabel() }}</strong></div>
                    @endif
                @endif
            </div>

            <div class="kpa-pr-actions">
                @if ($state === 'success')
                    <a href="{{ route('checkout.receipt', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}" target="_blank" class="kpa-pr-btn kpa-pr-btn--gold">
                        <i class="fas fa-print"></i> مشاهده و چاپ رسید پرداخت
                    </a>
                @elseif ($order->isPayable())
                    <a href="{{ route('checkout.payment', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}" class="kpa-pr-btn kpa-pr-btn--gold">
                        <i class="fas fa-credit-card"></i> تلاش مجدد برای پرداخت
                    </a>
                @endif
                @auth
                    <a href="{{ route('account.orders') }}" class="kpa-pr-btn kpa-pr-btn--primary">سفارش‌های من</a>
                @endauth
                <a href="javascript:history.back()" class="kpa-pr-btn kpa-pr-btn--outline">بازگشت</a>
            </div>
        </div>
    </div>
@endsection
