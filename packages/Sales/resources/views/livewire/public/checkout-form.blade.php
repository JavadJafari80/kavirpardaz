<div class="kpa-co" dir="rtl">
    <style>
        .kpa-co {
            --co-green: var(--kpa-green, #076E57);
            --co-green-dark: var(--kpa-green-dark, #042530);
            --co-green-soft: var(--kpa-green-soft, #EDF4F0);
            --co-gold: var(--kpa-gold, #93B029);
            --co-gold-soft: var(--kpa-gold-soft, #FBF4E3);
            --co-border: var(--kpa-border, #E5E9E4);
            --co-muted: var(--kpa-muted, #758078);
            --co-danger: var(--kpa-danger, #B3261E);
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(280px, 1fr);
            gap: 1.5rem;
            align-items: start;
            margin-top: 1.5rem;
            color: var(--kpa-text, #13141C);
            font-family: var(--kpa-font, 'SG Kara', sans-serif);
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

        .kpa-co-card-head i { color: var(--co-gold); }
        .kpa-co-card-body { padding: 1.2rem; }

        .kpa-co-section {
            margin-bottom: 1.25rem;
            padding-bottom: 1.1rem;
            border-bottom: 1px dashed var(--co-border);
        }
        .kpa-co-section:last-of-type { border-bottom: 0; margin-bottom: 0; padding-bottom: 0; }

        .kpa-co-section-title {
            font-size: 0.82rem;
            font-weight: 800;
            color: var(--co-green-dark);
            margin-bottom: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .kpa-co-field { margin-bottom: 1rem; }
        .kpa-co-field:last-child { margin-bottom: 0; }

        .kpa-co-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--kpa-text, #13141C);
            margin-bottom: 0.4rem;
        }
        .kpa-co-label small { color: var(--co-muted); font-weight: 500; }

        .kpa-co-input {
            width: 100%;
            border: 1px solid var(--co-border-strong, #D3DACF);
            border-radius: 0.6rem;
            padding: 0.65rem 0.9rem;
            font-size: 0.9rem;
            font-family: inherit;
            background: #fff;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .kpa-co-input:focus {
            outline: 2px solid var(--co-green-soft);
            border-color: var(--co-green);
        }
        .kpa-co-input.is-invalid {
            border-color: var(--co-danger);
            background: #FFF8F7;
        }

        .kpa-co-type {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.65rem;
        }
        .kpa-co-type__btn {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.75rem 0.85rem;
            border: 1px solid var(--co-border-strong, #D3DACF);
            border-radius: 0.7rem;
            background: #fff;
            cursor: pointer;
            font-family: inherit;
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--co-muted);
            text-align: right;
            transition: all .15s ease;
        }
        .kpa-co-type__btn i { color: #9AA59B; }
        .kpa-co-type__btn.is-active {
            border-color: var(--co-green);
            background: var(--co-green-soft);
            color: var(--co-green-dark);
            box-shadow: inset -3px 0 0 var(--co-gold);
        }
        .kpa-co-type__btn.is-active i { color: var(--co-green); }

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
            border-color: #C4D9CE;
            color: var(--co-green-dark);
        }

        .kpa-co-steps {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .kpa-co-step {
            flex: 1;
            text-align: center;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--co-muted);
            padding: 0.45rem 0.4rem;
            border-radius: 999px;
            background: var(--kpa-surface-alt, #FBFCFA);
            border: 1px solid var(--co-border);
        }
        .kpa-co-step.is-active {
            background: var(--co-green);
            border-color: var(--co-green);
            color: #fff;
        }
        .kpa-co-step.is-done {
            background: var(--co-green-soft);
            border-color: #C4D9CE;
            color: var(--co-green-dark);
        }

        .kpa-co-review {
            display: grid;
            gap: 0.55rem;
        }
        .kpa-co-review__row {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.55rem 0.7rem;
            border-radius: 0.55rem;
            background: var(--kpa-surface-alt, #FBFCFA);
            font-size: 0.84rem;
        }
        .kpa-co-review__row span { color: var(--co-muted); }
        .kpa-co-review__row strong { color: var(--co-green-dark); text-align: left; }

        .kpa-co-line {
            display: flex;
            justify-content: space-between;
            gap: 0.6rem;
            padding: 0.45rem 0;
            font-size: 0.85rem;
            color: var(--co-muted);
            border-bottom: 1px dashed var(--co-border);
        }
        .kpa-co-line:last-of-type { border-bottom: none; }
        .kpa-co-line strong { color: var(--kpa-text, #13141C); direction: ltr; white-space: nowrap; }
        .kpa-co-line strong small { direction: rtl; display: inline-block; }
        .kpa-co-line.is-total {
            border-top: 1px solid var(--co-border);
            border-bottom: none;
            margin-top: 0.4rem;
            padding-top: 0.7rem;
            font-size: 1rem;
            font-weight: 800;
            color: var(--co-green-dark);
        }
        .kpa-co-line.is-total strong { color: var(--co-green-dark); }
        .kpa-co-line.is-discount strong { color: var(--co-danger); }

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

        .kpa-co-actions { display: grid; gap: 0.55rem; margin-top: 1rem; }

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
            font-family: inherit;
        }
        .kpa-co-submit:hover { background: var(--co-green-dark); }
        .kpa-co-submit[disabled] { opacity: .55; cursor: not-allowed; }

        .kpa-co-secondary {
            display: block;
            width: 100%;
            text-align: center;
            background: #fff;
            color: var(--co-green-dark);
            font-weight: 700;
            font-size: 0.88rem;
            padding: 0.75rem 1rem;
            border-radius: 0.7rem;
            border: 1px solid var(--co-border-strong, #D3DACF);
            cursor: pointer;
            font-family: inherit;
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
            .kpa-co { grid-template-columns: 1fr; }
        }
        @media (max-width: 480px) {
            .kpa-co-type { grid-template-columns: 1fr; }
        }
    </style>

    <div class="kpa-co-card">
        <div class="kpa-co-card-head">
            <i class="fas fa-id-card"></i>
            {{ $step === 'review' ? 'بازبینی اطلاعات هویتی' : 'تکمیل اطلاعات هویتی' }}
        </div>
        <div class="kpa-co-card-body">
            @if ($contextError)
                <div class="kpa-co-alert">{{ $contextError }}</div>
                <a href="{{ route('home') }}" class="kpa-co-back">بازگشت به صفحه اصلی</a>
            @else
                <div class="kpa-co-steps" aria-label="مراحل تکمیل سفارش">
                    <div class="kpa-co-step {{ $step === 'identity' ? 'is-active' : 'is-done' }}">۱. اطلاعات هویتی</div>
                    <div class="kpa-co-step {{ $step === 'review' ? 'is-active' : '' }}">۲. بازبینی و تأیید</div>
                </div>

                @if ($step === 'identity')
                    <p class="kpa-co-alert kpa-co-alert--info">
                        برای ثبت نهایی سفارش نرم‌افزار، تکمیل اطلاعات هویتی و نشانی الزامی است.
                    </p>

                    <div class="kpa-co-section">
                        <div class="kpa-co-section-title"><i class="fas fa-user"></i> اطلاعات عمومی</div>

                        <div class="kpa-co-field">
                            <label class="kpa-co-label" for="co-name">نام و نام خانوادگی <small>(ضروری)</small></label>
                            <input id="co-name" type="text" wire:model.blur="buyerName" class="kpa-co-input @error('buyerName') is-invalid @enderror" placeholder="مثال: علی محمدی" autocomplete="name">
                            @error('buyerName') <p class="kpa-co-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="kpa-co-field">
                            <label class="kpa-co-label" for="co-mobile">شماره تلفن همراه <small>(ضروری)</small></label>
                            <input id="co-mobile" type="tel" wire:model.blur="buyerMobile" class="kpa-co-input @error('buyerMobile') is-invalid @enderror" placeholder="۰۹۱۲۳۴۵۶۷۸۹" style="direction: ltr; text-align: right;" inputmode="numeric" autocomplete="tel">
                            @error('buyerMobile') <p class="kpa-co-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="kpa-co-section">
                        <div class="kpa-co-section-title"><i class="fas fa-building-user"></i> نوع مشتری</div>
                        <div class="kpa-co-type" role="radiogroup" aria-label="نوع مشتری">
                            <button type="button"
                                    class="kpa-co-type__btn {{ $customerType === 'individual' ? 'is-active' : '' }}"
                                    wire:click="$set('customerType', 'individual')"
                                    aria-pressed="{{ $customerType === 'individual' ? 'true' : 'false' }}">
                                <i class="fas fa-user"></i>
                                <span>شخص حقیقی</span>
                            </button>
                            <button type="button"
                                    class="kpa-co-type__btn {{ $customerType === 'company' ? 'is-active' : '' }}"
                                    wire:click="$set('customerType', 'company')"
                                    aria-pressed="{{ $customerType === 'company' ? 'true' : 'false' }}">
                                <i class="fas fa-building"></i>
                                <span>شخص حقوقی</span>
                            </button>
                        </div>
                        @error('customerType') <p class="kpa-co-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="kpa-co-section">
                        <div class="kpa-co-section-title">
                            <i class="fas fa-fingerprint"></i>
                            {{ $customerType === 'company' ? 'اطلاعات شخص حقوقی' : 'اطلاعات شخص حقیقی' }}
                        </div>

                        @if ($customerType === 'individual')
                            <div class="kpa-co-field">
                                <label class="kpa-co-label" for="co-national">کد ملی <small>(ضروری)</small></label>
                                <input id="co-national" type="text" wire:model.blur="buyerNationalId" class="kpa-co-input @error('buyerNationalId') is-invalid @enderror" style="direction: ltr; text-align: right;" maxlength="10" inputmode="numeric" placeholder="۱۰ رقم">
                                @error('buyerNationalId') <p class="kpa-co-error">{{ $message }}</p> @enderror
                            </div>
                        @else
                            <div class="kpa-co-field">
                                <label class="kpa-co-label" for="co-company">نام شرکت <small>(ضروری)</small></label>
                                <input id="co-company" type="text" wire:model.blur="buyerCompany" class="kpa-co-input @error('buyerCompany') is-invalid @enderror" placeholder="نام رسمی شرکت">
                                @error('buyerCompany') <p class="kpa-co-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="kpa-co-field">
                                <label class="kpa-co-label" for="co-company-nid">شناسه ملی شرکت <small>(ضروری)</small></label>
                                <input id="co-company-nid" type="text" wire:model.blur="buyerCompanyNationalId" class="kpa-co-input @error('buyerCompanyNationalId') is-invalid @enderror" style="direction: ltr; text-align: right;" maxlength="11" inputmode="numeric" placeholder="۱۱ رقم">
                                @error('buyerCompanyNationalId') <p class="kpa-co-error">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>

                    <div class="kpa-co-section">
                        <div class="kpa-co-section-title"><i class="fas fa-location-dot"></i> اطلاعات نشانی</div>
                        <div class="kpa-co-field">
                            <label class="kpa-co-label" for="co-address">آدرس کامل <small>(ضروری)</small></label>
                            <textarea id="co-address" rows="3" wire:model.blur="buyerAddress" class="kpa-co-input @error('buyerAddress') is-invalid @enderror" placeholder="استان، شهر، خیابان، پلاک، واحد"></textarea>
                            @error('buyerAddress') <p class="kpa-co-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="kpa-co-field">
                            <label class="kpa-co-label" for="co-postal">کد پستی ۱۰ رقمی <small>(ضروری)</small></label>
                            <input id="co-postal" type="text" wire:model.blur="buyerPostalCode" class="kpa-co-input @error('buyerPostalCode') is-invalid @enderror" style="direction: ltr; text-align: right;" maxlength="10" inputmode="numeric" placeholder="۱۲۳۴۵۶۷۸۹۰">
                            @error('buyerPostalCode') <p class="kpa-co-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="kpa-co-actions">
                        <button type="button" class="kpa-co-submit" wire:click="goToReview" wire:loading.attr="disabled" wire:target="goToReview">
                            <span wire:loading.remove wire:target="goToReview"><i class="fas fa-eye"></i> بازبینی اطلاعات</span>
                            <span wire:loading wire:target="goToReview"><i class="fas fa-spinner fa-spin"></i> در حال بررسی…</span>
                        </button>
                    </div>
                @else
                    <div class="kpa-co-review">
                        <div class="kpa-co-review__row"><span>نام و نام خانوادگی</span><strong class="rtl">{{ $buyerName }}</strong></div>
                        <div class="kpa-co-review__row"><span>موبایل</span><strong dir="ltr">{{ $buyerMobile }}</strong></div>
                        <div class="kpa-co-review__row"><span>نوع مشتری</span><strong>{{ $typeLabels[$customerType] ?? $customerType }}</strong></div>
                        @if ($customerType === 'individual')
                            <div class="kpa-co-review__row"><span>کد ملی</span><strong dir="ltr">{{ $buyerNationalId }}</strong></div>
                        @else
                            <div class="kpa-co-review__row"><span>نام شرکت</span><strong class="rtl">{{ $buyerCompany }}</strong></div>
                            <div class="kpa-co-review__row"><span>شناسه ملی شرکت</span><strong dir="ltr">{{ $buyerCompanyNationalId }}</strong></div>
                        @endif
                        <div class="kpa-co-review__row"><span>آدرس</span><strong class="rtl">{{ $buyerAddress }}</strong></div>
                        <div class="kpa-co-review__row"><span>کد پستی</span><strong dir="ltr">{{ $buyerPostalCode }}</strong></div>
                    </div>

                    <div class="kpa-co-actions">
                        <button type="button" class="kpa-co-submit" wire:click="confirmOrder" wire:loading.attr="disabled" wire:target="confirmOrder">
                            <span wire:loading.remove wire:target="confirmOrder"><i class="fas fa-lock"></i> تأیید نهایی و ثبت سفارش</span>
                            <span wire:loading wire:target="confirmOrder"><i class="fas fa-spinner fa-spin"></i> در حال ثبت سفارش…</span>
                        </button>
                        <button type="button" class="kpa-co-secondary" wire:click="backToIdentity">
                            <i class="fas fa-pen"></i> ویرایش اطلاعات
                        </button>
                    </div>
                @endif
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
                    @php
                        $itemDiscountPercent = (int) ($item['discount_percent'] ?? 0);
                        $itemListPrice = (float) ($item['list_price'] ?? $item['unit_price']);
                        $itemUnitPrice = (float) $item['unit_price'];
                        $itemLineDiscount = max(0, ($itemListPrice - $itemUnitPrice) * max(1, (int) $item['quantity']));
                    @endphp
                    <div class="kpa-co-line" wire:key="line-{{ $loop->index }}-{{ $item['type'] }}-{{ $item['id'] ?? 0 }}">
                        <span>
                            {{ $item['name'] }}
                            @if ((int) $item['quantity'] > 1)
                                <small>× {{ $item['quantity'] }}</small>
                            @endif
                            @if ($itemDiscountPercent > 0)
                                <small style="display:block;color:#076E57;font-weight:700;">{{ $itemDiscountPercent }}٪ تخفیف
                                    @if ($itemLineDiscount > 0)
                                        (−{{ number_format($itemLineDiscount, 0) }} {{ $currency }})
                                    @endif
                                </small>
                            @endif
                        </span>
                        <strong>
                            @if ($itemDiscountPercent > 0 && $itemListPrice > $itemUnitPrice)
                                <span style="display:block;font-size:0.72rem;color:#9AA59B;text-decoration:line-through;font-weight:600;">
                                    {{ number_format($itemListPrice * max(1, (int) $item['quantity']), 0) }}
                                </span>
                            @endif
                            {{ number_format((float) $item['line_total'], 0) }} <small>{{ $currency }}</small>
                        </strong>
                    </div>
                @endforeach

                @php $compositionRule = $calc['composition_discount_rule'] ?? null; @endphp
                @if ((float) ($calc['composition_discount'] ?? 0) > 0 && is_array($compositionRule))
                    <div class="kpa-co-line is-discount">
                        <span>
                            {{ $compositionRule['label'] ?: 'تخفیف ترکیبی' }}
                            @if ((int) ($compositionRule['percent'] ?? 0) > 0)
                                <small>({{ (int) $compositionRule['percent'] }}٪)</small>
                            @endif
                        </span>
                        <strong>−{{ number_format((float) $calc['composition_discount'], 0) }} <small>{{ $currency }}</small></strong>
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

                <a href="javascript:history.back()" class="kpa-co-back"><i class="fas fa-arrow-right"></i> بازگشت به ماشین‌حساب و اصلاح انتخاب‌ها</a>
            @endif
        </div>
    </div>
</div>
