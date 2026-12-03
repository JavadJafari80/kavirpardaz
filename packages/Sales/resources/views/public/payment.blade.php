@extends('layouts.public')

@section('title_suffix', ' - پرداخت سفارش '.$order->order_number)

@section('content')
    <div class="kpa-page">
        <x-public.ui.page-hero
            eyebrow="مرحله پرداخت"
            title="پرداخت سفارش"
            lead="سفارش شما ثبت شد؛ برای تکمیل خرید مبلغ زیر را از طریق درگاه پرداخت امن بپردازید."
        />

        <div class="kpa-page-wrap pb-16">
            <x-public.ui.breadcrumb :items="[
                ['label' => 'صفحه اصلی', 'url' => route('home')],
                ['label' => 'سفارش‌ها'],
                ['label' => 'پرداخت '.$order->order_number],
            ]" />

            <div class="kpa-pay kpa-ui-card max-w-[640px] mx-auto mt-2" dir="rtl">
                <style>
                    .kpa-pay {
                        overflow: hidden;
                        font-family: var(--kpa-font, 'SG Kara', sans-serif);
                    }

                    .kpa-pay-head {
                        background: linear-gradient(135deg, #042530, #076E57);
                        color: #fff;
                        padding: 1.2rem 1.4rem;
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        flex-wrap: wrap;
                        gap: 0.5rem;
                    }

                    .kpa-pay-head h2 {
                        margin: 0;
                        font-size: 1rem;
                        font-weight: 800;
                        display: flex;
                        align-items: center;
                        gap: 0.5rem;
                    }

                    .kpa-pay-head i {
                        color: #93B029;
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
                        color: #454C59;
                    }

                    .kpa-pay-line strong {
                        color: #13141C;
                        direction: ltr;
                    }

                    .kpa-pay-line strong small {
                        direction: rtl;
                        display: inline-block;
                    }

                    .kpa-pay-total {
                        border-top: 1px dashed #D3DACF;
                        margin-top: 0.5rem;
                        padding-top: 0.8rem;
                        font-size: 1.05rem;
                        font-weight: 800;
                        color: #042530;
                    }

                    .kpa-pay-total strong {
                        color: #042530;
                    }

                    .kpa-pay-actions {
                        padding: 0 1.4rem 1.4rem;
                    }

                    .kpa-pay-wallet {
                        margin-bottom: 0.9rem;
                        padding: 0.85rem 1rem;
                        border: 1px solid #E5E9E4;
                        border-radius: 0.85rem;
                        background: #F7FBF9;
                    }

                    .kpa-pay-wallet label {
                        display: flex;
                        align-items: flex-start;
                        gap: 0.6rem;
                        cursor: pointer;
                        font-size: 0.85rem;
                        color: #13141C;
                    }

                    .kpa-pay-wallet input[type="checkbox"] {
                        margin-top: 0.2rem;
                        accent-color: #076E57;
                    }

                    .kpa-pay-note {
                        font-size: 0.72rem;
                        color: #454C59;
                        line-height: 1.8;
                        padding: 0 1.4rem 1.2rem;
                        margin: 0;
                    }

                    .kpa-pay-links {
                        padding: 0 1.4rem 1.2rem;
                        display: flex;
                        gap: 1rem;
                        justify-content: space-between;
                        font-size: 0.8rem;
                    }

                    .kpa-pay-links a {
                        color: #076E57;
                        text-decoration: underline;
                        font-weight: 600;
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
                            <div class="kpa-pay-wallet">
                                <label>
                                    <input type="checkbox" name="use_wallet" value="1" id="use_wallet"
                                           @checked(old('use_wallet', bccomp((string) ($walletBalance ?? '0'), '0', 2) > 0))>
                                    <span>
                                        استفاده از موجودی کیف پول
                                        <span style="display:block;font-size:0.75rem;color:#454C59;margin-top:0.2rem;">
                                            موجودی قابل استفاده: <strong dir="ltr">{{ number_format((float) ($walletBalance ?? 0), 0) }}</strong> تومان
                                        </span>
                                    </span>
                                </label>
                                <div class="kpa-ui-field mt-3">
                                    <label for="wallet_amount">مبلغ از کیف پول (اختیاری — خالی = حداکثر)</label>
                                    <input type="number" name="wallet_amount" id="wallet_amount" min="0" step="1000" dir="ltr"
                                           value="{{ old('wallet_amount') }}"
                                           placeholder="{{ number_format((float) min((float) ($walletBalance ?? 0), (float) $order->getOutstandingAmount()), 0, '.', '') }}">
                                </div>
                                @error('wallet') <div class="text-[#B84B42] text-xs mt-2">{{ $message }}</div> @enderror
                                @error('wallet_amount') <div class="text-[#B84B42] text-xs mt-2">{{ $message }}</div> @enderror
                            </div>
                        @endif
                        <x-public.ui.btn type="submit" variant="gold" size="lg" class="w-full">
                            <i class="fas fa-shield-halved"></i>
                            @if($order->source === \Packages\Sales\Models\Order::SOURCE_WALLET_TOPUP)
                                پرداخت و شارژ کیف پول
                            @else
                                پرداخت آنلاین
                            @endif
                        </x-public.ui.btn>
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
    </div>
@endsection