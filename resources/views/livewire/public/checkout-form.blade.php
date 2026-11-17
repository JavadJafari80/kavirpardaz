<div class="kpa-co" dir="rtl">
    <style>
        .kpa-co {
            --co-green: var(--kpa-green, #1D5948);
            --co-green-dark: var(--kpa-green-dark, #123D32);
            --co-green-soft: var(--kpa-green-soft, #EDF4F0);
            --co-gold: var(--kpa-gold, #C8A24A);
            --co-gold-soft: var(--kpa-gold-soft, #FBF4E3);
            --co-border: var(--kpa-border, #E5E9E4);
            --co-muted: var(--kpa-muted, #758078);
            --co-danger: var(--kpa-danger, #B3261E);
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(280px, 1fr);
            gap: 1.5rem;
            align-items: start;
            margin-top: 1.5rem;
            color: var(--kpa-text, #202923);
            font-family: var(--kpa-font, 'Vazirmatn', sans-serif);
        }

        .kpa-co-card {
            background: #fff;
            border: 1px solid var(--co-border);
            border-radius: 1rem;
            overflow: hidden;
        }

        .kpa-co-card-head {
            padding: 1rem 1.2rem;
            background: linear-gradient(180deg, #fff, var(--kpa-surface-alt, #FBFCFA));
            border-bottom: 1px solid var(--co-border);
            font-weight: 800;
            color: var(--co-green-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .kpa-co-card-head i {
            color: var(--co-gold);
        }

        .kpa-co-card-body {
            padding: 1.2rem;
        }

        .kpa-co-field {
            margin-bottom: 1rem;
        }

        .kpa-co-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--kpa-text, #202923);
            margin-bottom: 0.4rem;
        }

        .kpa-co-label small {
            color: var(--co-muted);
            font-weight: 500;
        }

        .kpa-co-input {
            width: 100%;
            border: 1px solid var(--co-border-strong, #D3DACF);
            border-radius: 0.6rem;
            padding: 0.65rem 0.9rem;
            font-size: 0.9rem;
            font-family: inherit;
            background: #fff;
        }

        .kpa-co-input:focus {
            outline: 2px solid var(--co-green-soft);
            border-color: var(--co-green);
        }

        .kpa-co-error {
            color: var(--co-danger);
            font-size: 0.75rem;
            margin-top: 0.3rem;
        }

        .kpa-co-alert {
            border-radius: 0.8rem;
            border: 1px solid #F2C4C0;
            background: #FDF1F0;
            color: var(--co-danger);
            padding: 0.8rem 1rem;
            font-size: 0.85rem;
            margin-bottom: 1rem;
        }

        .kpa-co-alert--info {
            background: var(--co-green-soft);
            border-color: var(--co-green);
            color: var(--co-green-dark);
        }

        .kpa-co-line {
            display: flex;
            justify-content: space-between;
            gap: 0.6rem;
            padding: 0.45rem 0;
            font-size: 0.85rem;
            color: var(--co-muted);
            border-bottom: 1px dashed var(--co-border);
        }

        .kpa-co-line:last-of-type {
            border-bottom: none;
        }

        .kpa-co-line strong {
            color: var(--kpa-text, #202923);
            direction: ltr;
            white-space: nowrap;
        }

        .kpa-co-line strong small {
            direction: rtl;
            display: inline-block;
        }

        .kpa-co-line.is-total {
            border-top: 1px solid var(--co-border);
            border-bottom: none;
            margin-top: 0.4rem;
            padding-top: 0.7rem;
            font-size: 1rem;
            font-weight: 800;
            color: var(--co-green-dark);
        }

        .kpa-co-line.is-total strong {
            color: var(--co-green-dark);
        }

        .kpa-co-line.is-discount strong {
            color: var(--co-danger);
        }

        .kpa-co-meta {
            font-size: 0.78rem;
            color: var(--co-muted);
            background: var(--kpa-surface-alt, #FBFCFA);
            border-radius: 0.6rem;
            padding: 0.6rem 0.8rem;
            margin-bottom: 0.8rem;
        }

        .kpa-co-badge {
            display: inline-flex;
            align-items: center;
            font-size: 0.7rem;
            font-weight: 700;
            background: var(--co-gold-soft);
            color: var(--kpa-gold-deep, #8A6B2E);
            border-radius: 999px;
            padding: 0.2rem 0.6rem;
        }

        .kpa-co-submit {
            display: block;
            width: 100%;
            text-align: center;
            background: var(--co-green);
            color: #fff;
            font-weight: 800;
            font-size: 0.95rem;
            padding: 0.85rem 1rem;
            border-radius: 0.7rem;
            border: 0;
            cursor: pointer;
            transition: background .15s ease;
        }

        .kpa-co-submit:hover {
            background: var(--co-green-dark);
        }

        .kpa-co-submit[disabled] {
            opacity: .55;
            cursor: not-allowed;
        }

        .kpa-co-back {
            display: block;
            text-align: center;
            margin-top: 0.6rem;
            font-size: 0.8rem;
            color: var(--co-muted);
            text-decoration: underline;
        }

        .kpa-co-empty {
            padding: 2rem;
            text-align: center;
            color: var(--co-muted);
        }

        @media (max-width: 1023px) {
            .kpa-co {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="kpa-co-card">
        <div class="kpa-co-card-head"><i class="fas fa-user-pen"></i> اطلاعات خریدار</div>
        <div class="kpa-co-card-body">
            @if ($contextError)
                <div class="kpa-co-alert">{{ $contextError }}</div>
                <a href="{{ route('home') }}" class="kpa-co-back">بازگشت به صفحه اصلی</a>
            @else
                <p class="kpa-co-meta">
                    <i class="fas fa-circle-info"></i>
                    خرید مهمان با شماره موبایل امکان‌پذیر است؛ ورود به حساب کاربری اختیاری است. اطلاعات مندرج در پیش‌فاکتور بعد از تأیید ثبت می‌شود.
                </p>

                <div class="kpa-co-field">
                    <label class="kpa-co-label" for="co-name">نام و نام خانوادگی <small>(ضروری)</small></label>
                    <input id="co-name" type="text" wire:model.blur="buyerName" class="kpa-co-input" placeholder="مثال: علی محمدی">
                    @error('buyerName') <p class="kpa-co-error">{{ $message }}</p> @enderror
                </div>

                <div class="kpa-co-field">
                    <label class="kpa-co-label" for="co-mobile">شماره موبایل <small>(ضروری)</small></label>
                    <input id="co-mobile" type="tel" wire:model.blur="buyerMobile" class="kpa-co-input" placeholder="۰۹۱۲۳۴۵۶۷۸۹" style="direction: ltr; text-align: right;">
                    @error('buyerMobile') <p class="kpa-co-error">{{ $message }}</p> @enderror
                </div>

                <div class="kpa-co-field">
                    <label class="kpa-co-label" for="co-company">نام کسب‌وکار / شرکت <small>(اختیاری — برای فاکتور)</small></label>
                    <input id="co-company" type="text" wire:model.blur="buyerCompany" class="kpa-co-input">
                    @error('buyerCompany') <p class="kpa-co-error">{{ $message }}</p> @enderror
                </div>

                <div class="kpa-co-field">
                    <label class="kpa-co-label" for="co-national">شناسه ملی / کد اقتصادی <small>(اختیاری — فاکتور رسمی)</small></label>
                    <input id="co-national" type="text" wire:model.blur="buyerNationalId" class="kpa-co-input" style="direction: ltr; text-align: right;">
                    @error('buyerNationalId') <p class="kpa-co-error">{{ $message }}</p> @enderror
                </div>
            @endif
        </div>
    </div>

    <div class="kpa-co-card">
        <div class="kpa-co-card-head"><i class="fas fa-receipt"></i> پیش‌فاکتور</div>
        <div class="kpa-co-card-body">
            @if (empty($context))
                <div class="kpa-co-empty">انتخابی برای تسویه وجود ندارد.</div>
            @else
                @php
                    $calc = $context['calculation'];
                    $plan = $context['plan'];
                    $period = $context['period'];
                    $currency = $calc['currency'];
                @endphp

                <p class="kpa-co-meta">
                    <strong style="color: var(--co-green-dark);">{{ $plan->product?->name }}</strong>
                    — {{ $plan->name }}
                    @if ($plan->level)
                        <span class="kpa-co-badge">سطح: {{ $plan->level }}</span>
                    @endif
                    @if ($period)
                        <span class="kpa-co-badge">اشتراک {{ $period->label() }}</span>
                    @endif
                </p>

                @foreach ($calc['items'] as $item)
                    <div class="kpa-co-line" wire:key="line-{{ $loop->index }}-{{ $item['type'] }}-{{ $item['id'] ?? 0 }}">
                        <span>
                            {{ $item['name'] }}
                            @if ((int) $item['quantity'] > 1)
                                <small>× {{ $item['quantity'] }}</small>
                            @endif
                        </span>
                        <strong>{{ number_format((float) $item['line_total'], 0) }} <small>{{ $currency }}</small></strong>
                    </div>
                @endforeach

                @if ((float) $calc['promotion_discount'] > 0)
                    <div class="kpa-co-line is-discount">
                        <span>تخفیف پروموشن</span>
                        <strong>−{{ number_format((float) $calc['promotion_discount'], 0) }} <small>{{ $currency }}</small></strong>
                    </div>
                @endif
                @if ((float) $calc['concurrent_discount'] > 0)
                    <div class="kpa-co-line is-discount">
                        <span>{{ $plan->concurrent_discount_label ?: 'تخفیف خرید همزمان' }}</span>
                        <strong>−{{ number_format((float) $calc['concurrent_discount'], 0) }} <small>{{ $currency }}</small></strong>
                    </div>
                @endif
                @if ((float) $calc['period_discount'] > 0)
                    <div class="kpa-co-line is-discount">
                        <span>تخفیف دوره اشتراک</span>
                        <strong>−{{ number_format((float) $calc['period_discount'], 0) }} <small>{{ $currency }}</small></strong>
                    </div>
                @endif
                <div class="kpa-co-line">
                    <span>مالیات و عوارض @if($calc['tax_rate']) <small>({{ $calc['tax_rate']['name'] }})</small>@endif</span>
                    <strong>{{ number_format((float) $calc['tax_amount'], 0) }} <small>{{ $currency }}</small></strong>
                </div>
                @if ($period && (int) $period->free_months > 0)
                    <div class="kpa-co-meta" style="margin-top: 0.5rem;">
                        <i class="fas fa-gift" style="color: var(--co-gold);"></i>
                        شامل {{ $period->free_months }} ماه رایگان — پرداخت {{ $period->billedMonths() }} ماه از {{ $period->months }} ماه دوره.
                    </div>
                @endif

                <div class="kpa-co-line is-total">
                    <span>مبلغ قابل پرداخت</span>
                    <strong>{{ number_format((float) $calc['total'], 0) }} <small>{{ $currency }}</small></strong>
                </div>

                <button type="button"
                        class="kpa-co-submit"
                        style="margin-top: 1rem;"
                        wire:click="confirmOrder"
                        wire:loading.attr="disabled"
                        wire:target="confirmOrder">
                    <span wire:loading.remove wire:target="confirmOrder"><i class="fas fa-lock"></i> تأیید و ثبت سفارش</span>
                    <span wire:loading wire:target="confirmOrder"><i class="fas fa-spinner fa-spin"></i> در حال ثبت سفارش…</span>
                </button>
                <a href="javascript:history.back()" class="kpa-co-back"><i class="fas fa-arrow-right"></i> بازگشت به ماشین‌حساب و اصلاح انتخاب‌ها</a>
            @endif
        </div>
    </div>
</div>
