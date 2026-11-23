@extends('layouts.public')

@section('title_suffix', ' - پرداخت سفارش '.$order->order_number)

@section('content')
    <div class="kpa-container kpa-section">
        <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">صفحه اصلی</a>
            <span class="sep">/</span>
            <span>سفارش‌ها</span>
            <span class="sep">/</span>
            <span class="current">پرداخت {{ $order->order_number }}</span>
        </nav>

        <section class="kpa-hero">
            <span class="kpa-hero-badge"><i class="fas fa-credit-card"></i> مرحله پرداخت</span>
            <h1>پرداخت سفارش</h1>
            <p>سفارش شما ثبت شد؛ برای تکمیل خرید مبلغ زیر را از طریق درگاه پرداخت امن بپردازید.</p>
        </section>

        <div class="kpa-pay" dir="rtl">
            <style>
                .kpa-pay {
                    max-width: 640px;
                    margin: 1.5rem auto 0;
                    background: #fff;
                    border: 1px solid var(--kpa-border, #E5E9E4);
                    border-radius: 1rem;
                    overflow: hidden;
                    font-family: var(--kpa-font, 'Vazirmatn', sans-serif);
                }

                .kpa-pay-head {
                    background: linear-gradient(135deg, var(--kpa-green-dark, #123D32), var(--kpa-green, #1D5948));
                    color: #fff;
                    padding: 1.2rem 1.4rem;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    flex-wrap: wrap;
                    gap: 0.5rem;
                }

                .kpa-pay-head h2 {
                    font-size: 1rem;
                    font-weight: 800;
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                }

                .kpa-pay-head i {
                    color: var(--kpa-gold, #C8A24A);
                }

                .kpa-pay-body {
                    padding: 1.4rem;
                    display: flex;
                    flex-direction: column;
                    gap: 0.45rem;
                }

                .kpa-pay-line {
                    display: flex;
                    justify-content: space-between;
                    gap: 0.6rem;
                    padding: 0.4rem 0;
                    font-size: 0.85rem;
                    color: var(--kpa-muted, #758078);
                }

                .kpa-pay-line strong {
                    color: var(--kpa-text, #202923);
                    direction: ltr;
                }

                .kpa-pay-line strong small {
                    direction: rtl;
                    display: inline-block;
                }

                .kpa-pay-total {
                    border-top: 1px dashed var(--kpa-border-strong, #D3DACF);
                    margin-top: 0.5rem;
                    padding-top: 0.8rem;
                    font-size: 1.05rem;
                    font-weight: 800;
                    color: var(--kpa-green-dark, #123D32);
                }

                .kpa-pay-total strong {
                    color: var(--kpa-green-dark, #123D32);
                }

                .kpa-pay-actions {
                    padding: 0 1.4rem 1.4rem;
                }

                .kpa-pay-btn {
                    display: block;
                    width: 100%;
                    text-align: center;
                    background: var(--kpa-gold, #C8A24A);
                    color: #fff;
                    font-weight: 800;
                    padding: 0.9rem 1rem;
                    border-radius: 0.7rem;
                    text-decoration: none;
                    border: 0;
                    cursor: pointer;
                    font-family: inherit;
                    font-size: 0.95rem;
                }

                .kpa-pay-btn:hover {
                    background: var(--kpa-gold-deep, #8A6B2E);
                    color: #fff;
                }

                .kpa-pay-note {
                    font-size: 0.72rem;
                    color: var(--kpa-muted, #758078);
                    line-height: 1.8;
                    padding: 0 1.4rem 1.2rem;
                }

                .kpa-pay-links {
                    padding: 0 1.4rem 1.2rem;
                    display: flex;
                    gap: 1rem;
                    justify-content: space-between;
                    font-size: 0.8rem;
                }

                .kpa-pay-links a {
                    color: var(--kpa-green, #1D5948);
                    text-decoration: underline;
                }
            </style>

            <div class="kpa-pay-head">
                <h2><i class="fas fa-receipt"></i> سفارش {{ $order->order_number }}</h2>
                <span style="font-size: 0.8rem;">کد پیگیری: <strong style="letter-spacing: 1px;" dir="ltr">{{ $order->tracking_code }}</strong></span>
            </div>

            <div class="kpa-pay-body">
                <div class="kpa-pay-line"><span>خریدار</span><strong>{{ $order->getBuyerDisplayName() }}</strong></div>
                <div class="kpa-pay-line"><span>موبایل</span><strong dir="ltr">{{ $order->getBuyerDisplayMobile() }}</strong></div>
                <div class="kpa-pay-line"><span>محصول</span><strong>{{ $order->snapshot['product_name'] ?? '—' }}</strong></div>
                <div class="kpa-pay-line"><span>طرح / نسخه</span><strong>{{ $order->snapshot['plan']['name'] ?? '—' }}</strong></div>
                @if (($order->snapshot['period']['name'] ?? null))
                    <div class="kpa-pay-line"><span>دوره اشتراک</span><strong>{{ $order->snapshot['period']['name'] }}</strong></div>
                @endif
                <div class="kpa-pay-line"><span>تاریخ ثبت</span><strong dir="ltr">{{ $order->created_at?->format('Y-m-d H:i') }}</strong></div>

                <div class="kpa-pay-line kpa-pay-total">
                    <span>مبلغ قابل پرداخت</span>
                    <strong>{{ number_format((float) $order->getOutstandingAmount(), 0) }} <small>{{ $order->getCurrency() }}</small></strong>
                </div>
            </div>

            <div class="kpa-pay-actions">
                <form method="POST" action="{{ route('payment.initiate', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}" id="kpa-pay-form">
                    @csrf
                    @if(!empty($walletEligible) && auth()->check())
                        <div style="margin-bottom:0.9rem;padding:0.85rem 1rem;border:1px solid var(--kpa-border,#E5E9E4);border-radius:0.7rem;background:#F7FBF8;">
                            <label style="display:flex;align-items:flex-start;gap:0.6rem;cursor:pointer;font-size:0.85rem;color:var(--kpa-text,#202923);">
                                <input type="checkbox" name="use_wallet" value="1" id="use_wallet" style="margin-top:0.2rem;"
                                       @checked(old('use_wallet', bccomp((string) ($walletBalance ?? '0'), '0', 2) > 0))>
                                <span>
                                    استفاده از موجودی کیف پول
                                    <span style="display:block;font-size:0.75rem;color:var(--kpa-muted,#758078);margin-top:0.2rem;">
                                        موجودی قابل استفاده: <strong dir="ltr">{{ number_format((float) ($walletBalance ?? 0), 0) }}</strong> تومان
                                    </span>
                                </span>
                            </label>
                            <div style="margin-top:0.65rem;">
                                <label for="wallet_amount" style="font-size:0.72rem;color:var(--kpa-muted,#758078);">مبلغ از کیف پول (اختیاری — خالی = حداکثر)</label>
                                <input type="number" name="wallet_amount" id="wallet_amount" min="0" step="1000" dir="ltr"
                                       value="{{ old('wallet_amount') }}"
                                       placeholder="{{ number_format((float) min((float) ($walletBalance ?? 0), (float) $order->getOutstandingAmount()), 0, '.', '') }}"
                                       style="width:100%;margin-top:0.25rem;padding:0.55rem 0.7rem;border:1px solid var(--kpa-border,#E5E9E4);border-radius:0.5rem;font-family:inherit;">
                            </div>
                            @error('wallet') <div style="color:#B84B42;font-size:0.75rem;margin-top:0.4rem;">{{ $message }}</div> @enderror
                            @error('wallet_amount') <div style="color:#B84B42;font-size:0.75rem;margin-top:0.4rem;">{{ $message }}</div> @enderror
                        </div>
                    @endif
                    <button type="submit" class="kpa-pay-btn">
                        <i class="fas fa-shield-halved"></i>
                        @if($order->source === \App\Models\Order::SOURCE_WALLET_TOPUP)
                            پرداخت و شارژ کیف پول
                        @else
                            پرداخت آنلاین
                        @endif
                    </button>
                </form>
            </div>

            <div class="kpa-pay-links">
                <a href="javascript:history.back()"><i class="fas fa-arrow-right"></i> بازگشت و اصلاح سفارش</a>
                <a href="{{ route('checkout.receipt', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}" target="_blank"><i class="fas fa-print"></i> مشاهده پیش‌فاکتور</a>
            </div>

            <p class="kpa-pay-note">
                <i class="fas fa-lock"></i> پس از کلیک روی «پرداخت آنلاین» به صفحه امن بانکی منتقل می‌شوید. تأیید نهایی پرداخت فقط پس از استعلام درگاه در سرور انجام می‌شود؛ از بستن صفحه تا بازگشت خودکار به سایت خودداری کنید.
            </p>
        </div>
    </div>
@endsection
