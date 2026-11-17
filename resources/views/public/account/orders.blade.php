@extends('layouts.public')

@section('title_suffix', ' - سفارش‌های من')

@section('content')
    <div class="kpa-container kpa-section">
        <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">صفحه اصلی</a>
            <span class="sep">/</span>
            <span class="current">سفارش‌های من</span>
        </nav>

        <section class="kpa-hero">
            <span class="kpa-hero-badge"><i class="fas fa-box-archive"></i> سفارش‌های من</span>
            <h1>سفارش‌های من</h1>
            <p>وضعیت سفارش‌ها، پرداخت‌ها و رسیدها را در یک نگاه ببینید.</p>
        </section>

        <div class="kpa-ao" dir="rtl">
            <style>
                .kpa-ao {
                    margin-top: 1.5rem;
                    display: flex;
                    flex-direction: column;
                    gap: 1rem;
                    font-family: var(--kpa-font, 'Vazirmatn', sans-serif);
                }

                .kpa-ao-card {
                    background: #fff;
                    border: 1px solid var(--kpa-border, #E5E9E4);
                    border-radius: 1rem;
                    padding: 1.2rem 1.3rem;
                }

                .kpa-ao-head {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    gap: 1rem;
                    flex-wrap: wrap;
                }

                .kpa-ao-title {
                    font-weight: 800;
                    color: var(--kpa-green-dark, #123D32);
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                }

                .kpa-ao-title small {
                    color: var(--kpa-muted, #758078);
                    font-weight: 500;
                }

                .kpa-ao-badge {
                    font-size: 0.72rem;
                    font-weight: 700;
                    border-radius: 999px;
                    padding: 0.3rem 0.8rem;
                    white-space: nowrap;
                }

                .kpa-ao-badge--paid { background: var(--kpa-green-soft, #EDF4F0); color: var(--kpa-green-dark, #123D32); }
                .kpa-ao-badge--failed { background: #FDF1F0; color: var(--kpa-danger, #B3261E); }
                .kpa-ao-badge--unpaid { background: var(--kpa-gold-soft, #FBF4E3); color: var(--kpa-gold-deep, #8A6B2E); }

                .kpa-ao-meta {
                    font-size: 0.8rem;
                    color: var(--kpa-muted, #758078);
                    margin-top: 0.6rem;
                    display: flex;
                    flex-wrap: wrap;
                    gap: 0.4rem 1.5rem;
                }

                .kpa-ao-meta strong {
                    color: var(--kpa-text, #202923);
                    direction: ltr;
                }

                .kpa-ao-actions {
                    display: flex;
                    gap: 0.5rem;
                    flex-wrap: wrap;
                    margin-top: 0.9rem;
                }

                .kpa-ao-btn {
                    display: inline-flex;
                    align-items: center;
                    gap: 0.4rem;
                    font-size: 0.8rem;
                    font-weight: 700;
                    border-radius: 0.6rem;
                    padding: 0.5rem 1rem;
                    text-decoration: none;
                    border: 1px solid var(--kpa-border-strong, #D3DACF);
                    color: var(--kpa-text, #202923);
                    background: #fff;
                }

                .kpa-ao-btn--pay {
                    background: var(--kpa-gold, #C8A24A);
                    border-color: var(--kpa-gold, #C8A24A);
                    color: #fff;
                }

                .kpa-ao-btn--pay:hover { background: var(--kpa-gold-deep, #8A6B2E); color: #fff; }

                .kpa-ao-btn:hover { border-color: var(--kpa-green, #1D5948); color: var(--kpa-green-dark, #123D32); }

                .kpa-ao-items {
                    margin-top: 0.8rem;
                    border-top: 1px dashed var(--kpa-border, #E5E9E4);
                    padding-top: 0.7rem;
                }

                .kpa-ao-item {
                    display: flex;
                    justify-content: space-between;
                    gap: 0.6rem;
                    font-size: 0.8rem;
                    color: var(--kpa-muted, #758078);
                    padding: 0.25rem 0;
                }

                .kpa-ao-item strong { color: var(--kpa-text, #202923); direction: ltr; }
                .kpa-ao-item strong small { direction: rtl; display: inline-block; }

                .kpa-ao-tx {
                    margin-top: 0.7rem;
                    background: var(--kpa-surface-alt, #FBFCFA);
                    border-radius: 0.6rem;
                    padding: 0.6rem 0.8rem;
                }

                .kpa-ao-tx-title {
                    font-size: 0.72rem;
                    font-weight: 700;
                    color: var(--kpa-green-dark, #123D32);
                    margin-bottom: 0.4rem;
                }

                .kpa-ao-tx-row {
                    display: flex;
                    justify-content: space-between;
                    gap: 0.6rem;
                    font-size: 0.72rem;
                    color: var(--kpa-muted, #758078);
                    padding: 0.15rem 0;
                }

                .kpa-ao-tx-row strong { color: var(--kpa-text, #202923); direction: ltr; font-weight: 600; }

                .kpa-ao-empty {
                    text-align: center;
                    padding: 3rem 1rem;
                    background: #fff;
                    border: 1px dashed var(--kpa-border-strong, #D3DACF);
                    border-radius: 1rem;
                    color: var(--kpa-muted, #758078);
                }

                .kpa-ao-empty a {
                    display: inline-block;
                    margin-top: 0.8rem;
                    background: var(--kpa-green, #1D5948);
                    color: #fff;
                    padding: 0.6rem 1.4rem;
                    border-radius: 0.6rem;
                    text-decoration: none;
                    font-weight: 700;
                }
            </style>

            @if ($orders->isEmpty())
                <div class="kpa-ao-empty">
                    <p>هنوز سفارشی برای حساب شما ثبت نشده است.</p>
                    <a href="{{ route('home') }}">مشاهده محصولات</a>
                </div>
            @else
                @foreach ($orders as $order)
                    <div class="kpa-ao-card" wire:key="order-{{ $order->id }}">
                        <div class="kpa-ao-head">
                            <div class="kpa-ao-title">
                                <i class="fas fa-file-invoice" style="color: var(--kpa-gold, #C8A24A);"></i>
                                سفارش {{ $order->order_number }}
                                <small dir="ltr">{{ $order->created_at?->format('Y-m-d') }}</small>
                            </div>
                            @php
                                $badge = $order->isFullyPaid() ? 'paid' : ($order->payment_status === 'failed' ? 'failed' : 'unpaid');
                            @endphp
                            <span class="kpa-ao-badge kpa-ao-badge--{{ $badge }}">
                                {{ $order->getPaymentStatusLabel() }}
                            </span>
                        </div>

                        <div class="kpa-ao-meta">
                            <span>محصول: <strong class="rtl" style="direction: rtl; display: inline;">{{ $order->snapshot['product_name'] ?? '—' }}</strong></span>
                            <span>طرح: <strong style="direction: rtl; display: inline;">{{ $order->snapshot['plan']['name'] ?? '—' }}</strong></span>
                            <span>مبلغ: <strong>{{ number_format((float) $order->total_amount, 0) }} {{ $order->getCurrency() }}</strong></span>
                            <span>کد پیگیری: <strong>{{ $order->tracking_code }}</strong></span>
                        </div>

                        <div class="kpa-ao-items">
                            @foreach ($order->items as $item)
                                <div class="kpa-ao-item">
                                    <span>{{ $item->product_name_snapshot }}@if($item->quantity > 1) <small>× {{ $item->quantity }}</small>@endif</span>
                                    <strong>{{ number_format((float) $item->line_total, 0) }} <small>{{ $order->getCurrency() }}</small></strong>
                                </div>
                            @endforeach

                            @if ($order->payments->isNotEmpty())
                                <div class="kpa-ao-tx">
                                    <p class="kpa-ao-tx-title"><i class="fas fa-credit-card"></i> تراکنش‌ها</p>
                                    @foreach ($order->payments->take(3) as $payment)
                                        <div class="kpa-ao-tx-row">
                                            <span>{{ $payment->getStatusLabel() }} — {{ $payment->gateway }}</span>
                                            <strong>{{ $payment->gateway_transaction_id ?? $payment->transaction_reference }}</strong>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="kpa-ao-actions">
                            @if ($order->isPayable())
                                <a class="kpa-ao-btn kpa-ao-btn--pay" href="{{ route('checkout.payment', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}">
                                    <i class="fas fa-credit-card"></i> پرداخت سفارش
                                </a>
                            @endif
                            <a class="kpa-ao-btn" href="{{ route('checkout.result', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}">
                                جزئیات و وضعیت
                            </a>
                            <a class="kpa-ao-btn" href="{{ route('checkout.receipt', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}" target="_blank">
                                <i class="fas fa-print"></i> {{ $order->isFullyPaid() ? 'رسید پرداخت' : 'پیش‌فاکتور' }}
                            </a>
                        </div>
                    </div>
                @endforeach

                <div>{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
@endsection
