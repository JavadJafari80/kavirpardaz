<div class="kpa-cl" dir="rtl">
    <style>
        .kpa-cl {
            --cl-green: var(--kpa-green, #1D5948);
            --cl-green-dark: var(--kpa-green-dark, #123D32);
            --cl-green-soft: var(--kpa-green-soft, #EDF4F0);
            --cl-gold: var(--kpa-gold, #C8A24A);
            --cl-gold-soft: var(--kpa-gold-soft, #FBF4E3);
            --cl-border: var(--kpa-border, #E5E9E4);
            --cl-muted: var(--kpa-muted, #758078);
            --cl-text: var(--kpa-text, #202923);
            --cl-radius: 1rem;
            display: flex;
            flex-direction: column;
            gap: 2rem;
            color: var(--cl-text);
            font-family: var(--kpa-font, 'Vazirmatn', sans-serif);
        }

        .kpa-cl-term {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background: #fff;
            border: 1px solid var(--cl-border);
            border-radius: 999px;
            padding: 0.35rem;
            width: fit-content;
            margin-inline: auto;
        }

        .kpa-cl-term button {
            border-radius: 999px;
            padding: 0.5rem 1.4rem;
            font-weight: 800;
            font-size: 0.9rem;
            color: var(--cl-muted);
            background: transparent;
            transition: background .15s ease, color .15s ease;
        }

        .kpa-cl-term button.is-active {
            background: var(--cl-green);
            color: #fff;
        }

        .kpa-cl-term-note {
            text-align: center;
            font-size: 0.8rem;
            color: var(--cl-muted);
        }

        .kpa-cl-plans {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1rem;
            align-items: stretch;
        }

        .kpa-cl-plan {
            position: relative;
            background: #fff;
            border: 1.5px solid var(--cl-border);
            border-radius: var(--cl-radius);
            padding: 1.3rem 1.2rem;
            display: flex;
            flex-direction: column;
            gap: 0.7rem;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .kpa-cl-plan:hover {
            border-color: var(--cl-green);
            box-shadow: var(--kpa-shadow-md, 0 10px 30px rgba(18,61,50,.08));
        }

        .kpa-cl-plan.is-custom {
            border-style: dashed;
            border-color: var(--cl-gold);
            background: linear-gradient(180deg, #fff, var(--cl-gold-soft));
        }

        .kpa-cl-plan-title {
            font-weight: 800;
            font-size: 1.1rem;
            color: var(--cl-green-dark);
        }

        .kpa-cl-plan-desc {
            font-size: 0.8rem;
            color: var(--cl-muted);
            min-height: 2rem;
        }

        .kpa-cl-was {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            color: var(--cl-muted);
        }

        .kpa-cl-was s {
            direction: ltr;
        }

        .kpa-cl-free {
            background: var(--cl-gold-soft);
            color: var(--kpa-gold-deep, #8A6B2E);
            font-weight: 700;
            font-size: 0.72rem;
            border-radius: 999px;
            padding: 0.18rem 0.6rem;
        }

        .kpa-cl-price {
            display: flex;
            align-items: baseline;
            gap: 0.4rem;
            direction: ltr;
            justify-content: flex-end;
        }

        .kpa-cl-price .kpa-cl-amount {
            font-size: 1.55rem;
            font-weight: 800;
            color: var(--cl-green-dark);
            font-variant-numeric: tabular-nums;
        }

        .kpa-cl-price small {
            color: var(--cl-muted);
            font-weight: 700;
            direction: rtl;
        }

        .kpa-cl-period-total {
            font-size: 0.78rem;
            color: var(--cl-muted);
            text-align: left;
            direction: rtl;
        }

        .kpa-cl-ticks {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .kpa-cl-ticks li {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
        }

        .kpa-cl-ticks li i {
            color: var(--cl-green);
            font-size: 0.8rem;
        }

        .kpa-cl-addon {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            border-top: 1px dashed var(--cl-border);
            padding-top: 0.75rem;
            font-size: 0.85rem;
            cursor: pointer;
            user-select: none;
        }

        .kpa-cl-addon input {
            width: 1.1rem;
            height: 1.1rem;
            accent-color: var(--cl-green);
        }

        .kpa-cl-addon small {
            color: var(--cl-muted);
        }

        .kpa-cl-actions {
            margin-top: auto;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .kpa-cl-btn {
            display: block;
            text-align: center;
            padding: 0.65rem 1rem;
            border-radius: 0.7rem;
            font-weight: 800;
            font-size: 0.9rem;
            text-decoration: none;
            border: 1.5px solid transparent;
            transition: background .15s ease, color .15s ease;
        }

        .kpa-cl-btn--primary {
            background: var(--cl-green);
            color: #fff;
        }

        .kpa-cl-btn--primary:hover {
            background: var(--cl-green-dark);
            color: #fff;
        }

        .kpa-cl-btn--outline {
            background: #fff;
            border-color: var(--cl-green);
            color: var(--cl-green-dark);
        }

        .kpa-cl-btn--outline:hover {
            background: var(--cl-green-soft);
            color: var(--cl-green-dark);
        }

        button.kpa-cl-btn {
            font-family: inherit;
            cursor: pointer;
        }

        .kpa-cl-btn--gold {
            background: var(--cl-gold);
            color: #fff;
        }

        .kpa-cl-btn--gold:hover {
            background: var(--kpa-gold-deep, #8A6B2E);
            color: #fff;
        }

        .kpa-cl-btn[disabled] {
            opacity: .55;
            cursor: not-allowed;
        }

        .kpa-cl-builder {
            background: #fff;
            border: 1.5px solid var(--cl-border);
            border-radius: var(--cl-radius);
            overflow: hidden;
        }

        .kpa-cl-builder-head {
            background: linear-gradient(135deg, var(--cl-green-dark), var(--cl-green));
            color: #fff;
            padding: 1.1rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .kpa-cl-builder-head h3 {
            font-weight: 800;
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .kpa-cl-builder-head h3 i {
            color: var(--cl-gold);
        }

        .kpa-cl-builder-meta {
            font-size: 0.8rem;
            opacity: .9;
        }

        .kpa-cl-builder-body {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
            gap: 1.25rem;
            padding: 1.4rem;
        }

        .kpa-cl-quiz {
            display: flex;
            flex-direction: column;
            gap: 1.1rem;
        }

        .kpa-cl-q {
            background: var(--kpa-surface-alt, #FBFCFA);
            border: 1px solid var(--cl-border);
            border-radius: 0.8rem;
            padding: 1rem 1.1rem;
        }

        .kpa-cl-q-text {
            font-weight: 800;
            font-size: 0.92rem;
            color: var(--cl-green-dark);
            margin-bottom: 0.65rem;
            display: flex;
            gap: 0.5rem;
            align-items: baseline;
        }

        .kpa-cl-q-text .kpa-cl-q-no {
            color: var(--cl-gold);
            font-size: 0.8rem;
        }

        .kpa-cl-q-help {
            font-size: 0.75rem;
            color: var(--cl-muted);
            margin-bottom: 0.65rem;
        }

        .kpa-cl-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .kpa-cl-chip {
            border: 1.5px solid var(--cl-border);
            background: #fff;
            border-radius: 0.7rem;
            padding: 0.55rem 0.9rem;
            text-align: right;
            cursor: pointer;
            transition: border-color .15s ease, background .15s ease;
        }

        .kpa-cl-chip b {
            display: block;
            font-size: 0.85rem;
            color: var(--cl-text);
        }

        .kpa-cl-chip small {
            display: block;
            font-size: 0.72rem;
            color: var(--cl-muted);
            margin-top: 0.15rem;
        }

        .kpa-cl-chip:hover {
            border-color: var(--cl-green);
        }

        .kpa-cl-chip.is-active {
            border-color: var(--cl-green);
            background: var(--cl-green-soft);
        }

        .kpa-cl-chip.is-active b {
            color: var(--cl-green-dark);
        }

        .kpa-cl-chip--inline {
            padding: 0.45rem 1.1rem;
        }

        .kpa-cl-chip--inline b {
            display: inline;
        }

        .kpa-cl-users {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .kpa-cl-users button {
            width: 2.3rem;
            height: 2.3rem;
            border-radius: 0.6rem;
            border: 1.5px solid var(--cl-border);
            background: #fff;
            color: var(--cl-green-dark);
            font-size: 1.1rem;
            font-weight: 800;
        }

        .kpa-cl-users button:disabled {
            opacity: .4;
            cursor: not-allowed;
        }

        .kpa-cl-users output {
            min-width: 2.6rem;
            text-align: center;
            font-weight: 800;
            font-size: 1.25rem;
            color: var(--cl-green-dark);
            direction: ltr;
        }

        .kpa-cl-users-hint {
            font-size: 0.75rem;
            color: var(--cl-muted);
            margin-top: 0.5rem;
        }

        .kpa-cl-hint {
            border-radius: 0.7rem;
            padding: 0.7rem 0.9rem;
            font-size: 0.82rem;
            display: flex;
            gap: 0.5rem;
            align-items: flex-start;
        }

        .kpa-cl-hint--info {
            background: var(--cl-green-soft);
            color: var(--cl-green-dark);
        }

        .kpa-cl-hint--ready {
            background: var(--cl-gold-soft);
            color: var(--kpa-gold-deep, #8A6B2E);
        }

        .kpa-cl-hint--match {
            background: var(--cl-green-soft);
            color: var(--cl-green-dark);
            border: 1px solid var(--cl-green);
        }

        .kpa-cl-systems {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }

        .kpa-cl-sys {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            border: 1px solid var(--cl-border);
            border-radius: 0.65rem;
            padding: 0.55rem 0.8rem;
            background: #fff;
        }

        .kpa-cl-sys.is-on {
            border-color: var(--cl-green);
            background: var(--cl-green-soft);
        }

        .kpa-cl-sys.is-off {
            opacity: .55;
        }

        .kpa-cl-sys-name {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.85rem;
            font-weight: 700;
        }

        .kpa-cl-sys-name .mark {
            width: 1.15rem;
            height: 1.15rem;
            border-radius: 50%;
            border: 1.5px solid var(--cl-border);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.6rem;
            color: transparent;
            flex-shrink: 0;
        }

        .kpa-cl-sys.is-on .mark {
            background: var(--cl-green);
            border-color: var(--cl-green);
            color: #fff;
        }

        .kpa-cl-sys-name em {
            font-style: normal;
            font-size: 0.68rem;
            background: var(--cl-gold-soft);
            color: var(--kpa-gold-deep, #8A6B2E);
            border-radius: 999px;
            padding: 0.1rem 0.5rem;
        }

        .kpa-cl-sys-price {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--cl-green-dark);
            white-space: nowrap;
            direction: ltr;
        }

        .kpa-cl-sys-price small {
            direction: rtl;
            display: inline-block;
            color: var(--cl-muted);
            font-weight: 600;
        }

        .kpa-cl-summary {
            background: var(--kpa-surface-alt, #FBFCFA);
            border: 1px solid var(--cl-border);
            border-radius: 0.8rem;
            padding: 1rem 1.1rem;
            margin-top: 1rem;
        }

        .kpa-cl-sum-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.3rem 0;
            font-size: 0.85rem;
            color: var(--cl-muted);
        }

        .kpa-cl-sum-line strong {
            color: var(--cl-text);
            direction: ltr;
            font-variant-numeric: tabular-nums;
        }

        .kpa-cl-sum-line strong small {
            direction: rtl;
            display: inline-block;
            font-weight: 600;
        }

        .kpa-cl-sum-line.is-discount strong {
            color: var(--kpa-danger, #B3261E);
        }

        .kpa-cl-sum-line.is-total {
            border-top: 1px dashed var(--cl-border);
            margin-top: 0.4rem;
            padding-top: 0.7rem;
            font-weight: 800;
            color: var(--cl-green-dark);
            font-size: 0.95rem;
        }

        .kpa-cl-sum-line.is-total strong {
            color: var(--cl-green-dark);
        }

        .kpa-cl-alert {
            border-radius: 0.7rem;
            border: 1px solid #F2C4C0;
            background: #FDF1F0;
            color: var(--kpa-danger, #B3261E);
            padding: 0.7rem 0.9rem;
            font-size: 0.82rem;
        }

        .kpa-cl-restart {
            background: transparent;
            border: none;
            color: var(--cl-muted);
            font-size: 0.78rem;
            cursor: pointer;
            text-decoration: underline;
        }

        @media (max-width: 1023px) {
            .kpa-cl-builder-body {
                grid-template-columns: 1fr;
            }

            .kpa-cl-plans {
                grid-template-columns: 1fr;
            }
        }
    </style>

    @if (isset($validationErrors['general']))
        <div class="kpa-cl-alert">{{ $validationErrors['general'] }}</div>
    @endif

    @if ($periods->count() > 1)
        <div>
            <div class="kpa-cl-term" role="group" aria-label="دوره اشتراک">
                @foreach ($periods as $period)
                    <button type="button"
                            wire:key="term-{{ $period->id }}"
                            class="{{ (int) $periodMonths === (int) $period->months ? 'is-active' : '' }}"
                            wire:click="setPeriod({{ $period->months }})">
                        {{ $period->label() }}
                    </button>
                @endforeach
            </div>
            <p class="kpa-cl-term-note">
                @php
                    $freePeriod = $periods->firstWhere('free_months', '>', 0) ?? $periods->first();
                @endphp
                @if ($freePeriod && (int) $freePeriod->free_months > 0)
                    با اشتراک {{ $freePeriod->label() }} {{ $freePeriod->free_months }} ماه رایگان است و مبلغ ماهانه با احتساب آن نمایش داده می‌شود.
                @else
                    مبلغ ماهانه بر اساس دوره انتخاب‌شده محاسبه می‌شود.
                @endif
            </p>
        </div>
    @endif

    <div class="kpa-cl-plans">
        @foreach ($readyCalculations as $entry)
            @php
                $plan = $entry['plan'];
                $calc = $entry['calculation'];
                $period = $plan->periodByMonths($periodMonths) ?? $plan->defaultPeriod();
                $hasDiscount = $period && (int) $period->free_months > 0 && ! empty($calc);
                $baseMonthly = null;
                if (! empty($calc)) {
                    // The pre-discount monthly rate: recurring items per billed month
                    // plus one-time items amortized over the period months.
                    $billedMonths = $period ? $period->billedMonths() : 1;
                    $months = max(1, (int) ($period?->months ?? 1));
                    $baseMonthly = ((float) $calc['recurring_total'] / max(1, $billedMonths))
                        + ((float) $calc['one_time_total'] / $months);
                }
            @endphp
            <article class="kpa-cl-plan" wire:key="plan-card-{{ $plan->id }}" id="plan-{{ str_replace('_', '-', $plan->slug) }}">
                <h3 class="kpa-cl-plan-title">{{ $plan->badge ?: $plan->name }}</h3>
                <p class="kpa-cl-plan-desc">{{ $plan->description }}</p>

                @if (! empty($calc))
                    @if ($hasDiscount)
                        <p class="kpa-cl-was">
                            <s>{{ number_format($baseMonthly, 0) }}</s>
                            <span class="kpa-cl-free">{{ $period->free_months }} ماه رایگان</span>
                        </p>
                    @endif
                    <div class="kpa-cl-price">
                        <span class="kpa-cl-amount">{{ number_format((float) $calc['effective_monthly'], 0) }}</span>
                        <small>تومان در ماه@if ($period) · {{ $period->label() }}@endif</small>
                    </div>
                    @if ($period)
                        <p class="kpa-cl-period-total">
                            مبلغ دوره {{ $period->label() }}:
                            {{ number_format((float) $calc['total'], 0) }} تومان
                            @if ($hasDiscount)
                                (پرداخت {{ $period->billedMonths() }} ماه)
                            @endif
                        </p>
                    @endif
                @else
                    <div class="kpa-cl-price"><span class="kpa-cl-amount">—</span></div>
                @endif

                <ul class="kpa-cl-ticks">
                    @foreach ($plan->modules()->where('is_active', true)->where('category', 'system')->get() as $system)
                        <li wire:key="tick-{{ $plan->id }}-{{ $system->id }}"><i class="fas fa-check"></i> {{ $system->name }}</li>
                    @endforeach
                </ul>

                @if ($entry['payroll_module'])
                    <label class="kpa-cl-addon" wire:key="addon-{{ $plan->id }}">
                        <input type="checkbox" wire:model.live="payrollAddons.{{ $plan->id }}">
                        <span>افزودن {{ $entry['payroll_module']->name }}
                            @if ($period)
                                <small>+{{ number_format((float) $entry['payroll_module']->price, 0) }} تومان در ماه</small>
                            @endif
                        </span>
                    </label>
                @endif

                <div class="kpa-cl-actions">
                    <button type="button"
                            class="kpa-cl-btn kpa-cl-btn--primary"
                            wire:click="buyReadyPlan({{ $plan->id }})"
                            wire:loading.attr="disabled"
                            wire:target="buyReadyPlan({{ $plan->id }})">
                        @if(in_array(($uiMode ?? 'public'), ['phone_quote', 'marketer'], true))
                            <span wire:loading.remove wire:target="buyReadyPlan({{ $plan->id }})"><i class="fas fa-check"></i> انتخاب برای پیش‌فاکتور</span>
                            <span wire:loading wire:target="buyReadyPlan({{ $plan->id }})"><i class="fas fa-spinner fa-spin"></i> در حال ثبت…</span>
                        @else
                            <span wire:loading.remove wire:target="buyReadyPlan({{ $plan->id }})"><i class="fas fa-lock"></i> ثبت سفارش و پرداخت</span>
                            <span wire:loading wire:target="buyReadyPlan({{ $plan->id }})"><i class="fas fa-spinner fa-spin"></i> در حال انتقال…</span>
                        @endif
                    </button>
                    @if(! in_array(($uiMode ?? 'public'), ['phone_quote', 'marketer'], true))
                        <a href="{{ route('contact') }}" class="kpa-cl-btn kpa-cl-btn--outline">درخواست خرید و مشاوره</a>
                    @endif
                </div>
            </article>
        @endforeach

        @if ($bundlePlan)
            <article class="kpa-cl-plan is-custom" wire:key="plan-card-custom" id="plan-{{ str_replace('_', '-', $bundlePlan->slug) }}">
                <h3 class="kpa-cl-plan-title">{{ $bundlePlan->badge ?: 'بسته اختصاصی' }}</h3>
                <p class="kpa-cl-plan-desc">{{ $bundlePlan->description ?: 'با چند سؤال کوتاه بسته خود را بسازید' }}</p>

                <div class="kpa-cl-price">
                    @if (! empty($bundleCalculation))
                        <span class="kpa-cl-amount">{{ number_format((float) $bundleCalculation['effective_monthly'], 0) }}</span>
                        <small>تومان در ماه</small>
                    @else
                        @php
                            $baseModule = $bundlePlan->modules()->where('is_active', true)->where('is_required', true)->orderBy('sort_order')->first();
                        @endphp
                        <span class="kpa-cl-amount">{{ $baseModule ? number_format((float) $baseModule->price, 0) : '—' }}</span>
                        <small>تومان در ماه — از</small>
                    @endif
                </div>
                <p class="kpa-cl-period-total">قیمت متناسب با انتخاب شما</p>

                <ul class="kpa-cl-ticks">
                    <li><i class="fas fa-check"></i> پاسخ به چند سؤال کوتاه</li>
                    <li><i class="fas fa-check"></i> انتخاب خودکار سیستم‌ها</li>
                    <li><i class="fas fa-check"></i> امکان افزودن کاربر</li>
                    <li><i class="fas fa-check"></i> ثبت درخواست در همین صفحه</li>
                </ul>

                <div class="kpa-cl-actions">
                    <a href="#cloud-builder" class="kpa-cl-btn kpa-cl-btn--gold">ساخت بسته اختصاصی</a>
                </div>
            </article>
        @endif
    </div>

    @if ($bundlePlan && $visibleQuestions->count() > 0)
        <div class="kpa-cl-builder" id="cloud-builder">
            <div class="kpa-cl-builder-head">
                <h3><i class="fas fa-wand-magic-sparkles"></i> بسته اختصاصی شما</h3>
                <span class="kpa-cl-builder-meta">
                    اشتراک {{ $bundlePeriod?->label() ?: ($periodMonths ? $periodMonths.' ماهه' : '—') }} ·
                    {{ $bundleUsers }} کاربر
                    @if ($bundlePeriod && (int) $bundlePeriod->free_months > 0)
                        · {{ $bundlePeriod->free_months }} ماه رایگان
                    @endif
                </span>
            </div>

            <div class="kpa-cl-builder-body">
                <div class="kpa-cl-quiz">
                    @forelse ($visibleQuestions as $question)
                        @php
                            $answerValue = $answers[$question->code] ?? null;
                        @endphp
                        <div class="kpa-cl-q" wire:key="q-{{ $question->code }}">
                            <p class="kpa-cl-q-text">
                                <span class="kpa-cl-q-no">{{ $loop->index + 1 }}.</span>
                                {{ $question->question }}
                            </p>
                            @if ($question->help_text)
                                <p class="kpa-cl-q-help">{{ $question->help_text }}</p>
                            @endif

                            @if ($question->isUserCount())
                                @php
                                    $usersOption = $bundleUsersOption;
                                    $maxTotal = $usersOption ? (int) $usersOption->max_quantity + max(0, (int) $bundlePlan->user_count) : (int) $bundlePlan->user_count;
                                @endphp
                                <div class="kpa-cl-users" role="group" aria-label="{{ $question->question }}">
                                    <button type="button" wire:click="setBundleUsers({{ $bundleUsers - 1 }})" @disabled($bundleUsers <= 1) aria-label="کاهش کاربر">−</button>
                                    <output>{{ $bundleUsers }}</output>
                                    <button type="button" wire:click="setBundleUsers({{ $bundleUsers + 1 }})" @disabled($bundleUsers >= $maxTotal) aria-label="افزودن کاربر">+</button>
                                </div>
                                @if ($usersOption)
                                    <p class="kpa-cl-users-hint">
                                        کاربر اول رایگان است و هر کاربر اضافه {{ number_format((float) $usersOption->unitPriceFor($bundlePeriod), 0) }} تومان در ماه (حداکثر {{ $maxTotal }} کاربر).
                                    </p>
                                @endif
                            @else
                                <div class="kpa-cl-chips {{ $question->isBoolean() ? 'kpa-cl-chips-inline' : '' }}" role="group">
                                    @foreach ($question->options as $option)
                                        <button type="button"
                                                wire:key="qo-{{ $question->code }}-{{ $option->id }}"
                                                class="kpa-cl-chip {{ $question->isBoolean() ? 'kpa-cl-chip--inline' : '' }} {{ $answerValue === $option->value ? 'is-active' : '' }}"
                                                wire:click="answer('{{ $question->code }}', '{{ $option->value }}')"
                                                aria-pressed="{{ $answerValue === $option->value ? 'true' : 'false' }}">
                                            <b>{{ $option->label }}</b>
                                            @if ($option->description)
                                                <small>{{ $option->description }}</small>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="kpa-cl-q-help">در حال حاضر سؤالی برای ساخت بسته تعریف نشده است.</p>
                    @endforelse

                    @if (isset($validationErrors['module_selection']))
                        <div class="kpa-cl-alert">{{ $validationErrors['module_selection'][0] }}</div>
                    @endif

                    @if ($bundleHint)
                        <div class="kpa-cl-hint kpa-cl-hint--{{ $bundleHint['state'] }}">
                            <i class="fas {{ $bundleHint['state'] === 'incomplete' ? 'fa-circle-info' : 'fa-circle-check' }}"></i>
                            <span>{{ $bundleHint['message'] }}</span>
                        </div>
                    @endif

                    <button type="button" class="kpa-cl-restart" wire:click="resetBundle">شروع مجدد پاسخ‌ها</button>
                </div>

                <div>
                    <h4 style="font-weight:800; color: var(--cl-green-dark); margin-bottom: 0.7rem; font-size: 0.95rem;">وضعیت سیستم‌ها</h4>
                    <div class="kpa-cl-systems">
                        @php
                            $bundleModules = $bundlePlan->modules()->where('is_active', true)->orderBy('category')->orderBy('sort_order')->get();
                        @endphp
                        @foreach ($bundleModules as $module)
                            @php
                                $on = isset($selectedModules[$module->id]);
                            @endphp
                            <div class="kpa-cl-sys {{ $on ? 'is-on' : 'is-off' }}" wire:key="sys-{{ $module->id }}">
                                <span class="kpa-cl-sys-name">
                                    <span class="mark"><i class="fas fa-check"></i></span>
                                    {{ $module->name }}
                                    @if ($module->is_required)
                                        <em>پایه</em>
                                    @elseif ($on)
                                        <button type="button"
                                                style="background:transparent;border:none;color:var(--kpa-danger,#B3261E);font-size:0.7rem;cursor:pointer;"
                                                wire:click="toggleModule({{ $module->id }})">حذف</button>
                                    @else
                                        <button type="button"
                                                style="background:transparent;border:none;color:var(--cl-green);font-size:0.7rem;cursor:pointer;"
                                                wire:click="toggleModule({{ $module->id }})">افزودن</button>
                                    @endif
                                </span>
                                @if ($on)
                                    <span class="kpa-cl-sys-price">
                                        {{ number_format((float) $module->price, 0) }} <small>تومان در ماه</small>
                                    </span>
                                @else
                                    <span class="kpa-cl-sys-price">—</span>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="kpa-cl-summary">
                        @if (! empty($bundleCalculation))
                            @php
                                $billedMonths = $bundlePeriod ? $bundlePeriod->billedMonths() : 1;
                            @endphp
                            <div class="kpa-cl-sum-line">
                                <span>مبلغ ماهانه بسته</span>
                                <strong>{{ number_format((float) $bundleCalculation['recurring_total'] / max(1, $billedMonths) + (float) $bundleCalculation['one_time_total'] / max(1, (int) ($bundlePeriod?->months ?? 1)), 0) }} <small>تومان</small></strong>
                            </div>
                            @if ($bundlePeriod && (int) $bundlePeriod->free_months > 0)
                                @php
                                    $bundleMonthlyUnits = 0;
                                    foreach ($bundleCalculation['items'] as $item) {
                                        $bundleMonthlyUnits += $item['billing_mode'] === 'monthly'
                                            ? (float) $item['unit_price']
                                            : (float) $item['unit_price'] / max(1, (int) $bundlePeriod->months);
                                    }
                                @endphp
                                <div class="kpa-cl-sum-line is-discount">
                                    <span>مبلغ ماهانه با {{ $bundlePeriod->free_months }} ماه رایگان</span>
                                    <strong>{{ number_format((float) $bundleCalculation['effective_monthly'], 0) }} <small>تومان</small></strong>
                                </div>
                            @endif
                            <div class="kpa-cl-sum-line is-total">
                                <span>مبلغ دوره {{ $bundlePeriod?->label() ?: ($periodMonths.' ماهه') }}</span>
                                <strong>{{ number_format((float) $bundleCalculation['total'], 0) }} <small>تومان</small></strong>
                            </div>
                            <div class="kpa-cl-sum-line">
                                <span>تعداد کاربران</span>
                                <strong>{{ $bundleUsers }} <small>کاربر</small></strong>
                            </div>
                        @else
                            <p style="font-size: 0.82rem; color: var(--cl-muted);">برای مشاهده مبلغ، به سؤال‌ها پاسخ دهید.</p>
                        @endif
                    </div>

                    <div class="kpa-cl-actions" style="margin-top: 1rem; display:flex; flex-direction:column; gap:0.5rem;">
                        <button type="button"
                                class="kpa-cl-btn kpa-cl-btn--primary"
                                wire:click="buyCustomBundle"
                                wire:loading.attr="disabled"
                                wire:target="buyCustomBundle">
                            <span wire:loading.remove wire:target="buyCustomBundle"><i class="fas fa-lock"></i> ثبت سفارش و پرداخت بسته اختصاصی</span>
                            <span wire:loading wire:target="buyCustomBundle"><i class="fas fa-spinner fa-spin"></i> در حال انتقال…</span>
                        </button>
                        <a href="{{ route('contact') }}" class="kpa-cl-btn kpa-cl-btn--outline">درخواست مشاوره این بسته</a>
                    </div>
                </div>
            </div>
        </div>
    @elseif ($bundlePlan)
        <div class="kpa-cl-builder">
            <div class="kpa-cl-builder-head">
                <h3><i class="fas fa-wand-magic-sparkles"></i> بسته اختصاصی</h3>
                <span class="kpa-cl-builder-meta">{{ $bundlePlan->description }}</span>
            </div>
            <div class="kpa-cl-builder-body">
                <p style="color: var(--cl-muted); font-size: 0.85rem;">در حال حاضر سؤالی برای ساخت بسته اختصاصی تعریف نشده است؛ از پنل مدیریت می‌توانید سؤال‌ها را اضافه کنید.</p>
            </div>
        </div>
    @endif

    @if ($showPrerequisiteModal)
        <div class="kpa-modal-backdrop" style="position:fixed;inset:0;background:rgba(18,61,50,.55);z-index:90;display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click="closePrerequisiteModal">
            <div class="kpa-modal" style="background:#fff;border-radius:1rem;max-width:420px;width:100%;padding:1.4rem;" wire:click.stop role="dialog" aria-modal="true">
                <h4 style="font-weight:800;color:var(--cl-green-dark);margin-bottom:.6rem;">{{ $prerequisiteModalTitle }}</h4>
                <p style="font-size:.85rem;color:var(--cl-muted);line-height:1.9;">{{ $prerequisiteMessage }}</p>
                <button type="button" wire:click="closePrerequisiteModal" class="kpa-cl-btn kpa-cl-btn--primary" style="margin-top:1rem;">متوجه شدم</button>
            </div>
        </div>
    @endif
</div>
