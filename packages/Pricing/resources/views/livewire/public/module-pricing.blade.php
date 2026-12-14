<div class="kpa-mp" dir="rtl">
    <style>
        /* ===== Module pricing calculator — scoped (kpa-mp) ===== */
        .kpa-mp {
            --mp-green: #076E57;
            --mp-green-dark: #042530;
            --mp-green-soft: #EDF4F0;
            --mp-gold: #93B029;
            --mp-gold-light: #B2D235;
            --mp-gold-deep: #8A6B2E;
            --mp-line: #E5E9E4;
            --mp-line-strong: #D3DACF;
            --mp-bg: #F7FBF9;
            --mp-text: #13141C;
            --mp-muted: #454C59;
            --mp-radius: 0.75rem;
            direction: rtl;
            color: var(--mp-text);
            font-family: var(--kpa-font, 'SG Kara', sans-serif);
        }

        .kpa-mp * { box-sizing: border-box; }

        /* Plan tabs */
        .kpa-mp-plan-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .kpa-mp-plan-tab {
            padding: 0.5rem 1.15rem;
            border: 1px solid var(--mp-line-strong);
            border-radius: 9999px;
            background: #fff;
            color: var(--mp-text);
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.18s var(--kpa-ease, ease);
        }

        .kpa-mp-plan-tab:hover { border-color: var(--mp-green); color: var(--mp-green); }

        .kpa-mp-plan-tab.is-active {
            background: var(--mp-green);
            border-color: var(--mp-green);
            color: #fff;
        }

        /* Layout */
        .kpa-mp-grid {
            display: grid;
            grid-template-columns: 300px minmax(0, 1fr) 300px;
            gap: 1.25rem;
            align-items: start;
        }

        .kpa-mp-sidebar,
        .kpa-mp-systems,
        .kpa-mp-options-col { min-width: 0; }

        .kpa-mp-sidebar-inner {
            position: sticky;
            top: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }

        /* Cards */
        .kpa-mp-card {
            background: #fff;
            border: 1px solid var(--mp-line);
            border-radius: var(--mp-radius);
            box-shadow: 0 2px 10px -4px rgb(32 41 35 / 0.08);
        }

        .kpa-mp-panel + .kpa-mp-panel { margin-top: 1.25rem; }

        .kpa-mp-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.95rem 1.1rem;
            border-bottom: 1px solid var(--mp-line);
            background: #FBFCFA;
            border-radius: var(--mp-radius) var(--mp-radius) 0 0;
        }

        .kpa-mp-panel-title {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            font-size: 0.98rem;
            font-weight: 800;
            color: var(--mp-text);
            margin: 0;
        }

        .kpa-mp-panel-title i { color: var(--mp-gold); }

        .kpa-mp-panel-count {
            font-size: 0.68rem;
            font-weight: 700;
            color: var(--mp-muted);
            background: var(--mp-bg);
            border: 1px solid var(--mp-line);
            border-radius: 9999px;
            padding: 0.2rem 0.65rem;
            white-space: nowrap;
        }

        .kpa-mp-panel-body { padding: 0.85rem; }

        /* Module items */
        .kpa-mp-items { display: flex; flex-direction: column; gap: 0.45rem; }

        .kpa-mp-item {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.62rem 0.75rem;
            border: 1px solid var(--mp-line);
            border-radius: 0.65rem;
            background: #fff;
            cursor: pointer;
            transition: border-color 0.16s ease, background 0.16s ease, box-shadow 0.16s ease;
        }

        .kpa-mp-item:hover { border-color: var(--mp-line-strong); background: #FCFDFB; }

        .kpa-mp-item:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px rgb(29 89 72 / 0.16);
        }

        .kpa-mp-item.is-selected {
            border-color: var(--mp-green);
            background: var(--mp-green-soft);
        }

        .kpa-mp-item.is-required { cursor: default; }

        .kpa-mp-check {
            width: 1.3rem;
            height: 1.3rem;
            flex: 0 0 1.3rem;
            border-radius: 0.35rem;
            border: 2px solid var(--mp-line-strong);
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 0.6rem;
            transition: all 0.16s ease;
        }

        .kpa-mp-item.is-selected .kpa-mp-check {
            background: var(--mp-green);
            border-color: var(--mp-green);
        }

        .kpa-mp-item-body { flex: 1 1 auto; min-width: 0; }

        .kpa-mp-item-name {
            display: block;
            font-size: 0.84rem;
            font-weight: 700;
            line-height: 1.6;
            color: var(--mp-text);
        }

        .kpa-mp-item-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.4rem;
            margin-top: 0.15rem;
            font-size: 0.66rem;
            color: var(--mp-muted);
        }

        .kpa-mp-item-meta .kp-mp-req {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            color: var(--mp-gold-deep);
            background: #FBF4E3;
            border: 1px solid #EAD9A6;
            border-radius: 9999px;
            padding: 0.08rem 0.5rem;
            font-weight: 700;
        }

        .kpa-mp-item-price {
            flex: 0 0 auto;
            font-size: 0.78rem;
            font-weight: 800;
            color: var(--mp-green);
            white-space: nowrap;
            direction: ltr;
            unicode-bidi: embed;
            font-variant-numeric: tabular-nums;
        }

        .kpa-mp-item-price small { font-size: 0.62rem; font-weight: 600; color: var(--mp-muted); }

        .kp-mp-prereq {
            display: block;
            font-size: 0.65rem;
            color: var(--mp-gold-deep);
            margin-top: 0.12rem;
            line-height: 1.7;
        }

        .kpa-mp-item.is-locked {
            background: #FAFBF9;
            border-style: dashed;
            opacity: 0.75;
            cursor: not-allowed;
        }

        .kpa-mp-item.is-locked.is-selected { opacity: 1; }

        .kp-mp-lock {
            display: block;
            font-size: 0.65rem;
            color: #A03B3B;
            margin-top: 0.12rem;
            line-height: 1.7;
        }

        /* Alert */
        .kpa-mp-alert {
            display: flex;
            align-items: flex-start;
            gap: 0.55rem;
            border: 1px solid #EFC3C0;
            background: #FBEDEC;
            color: #B3261E;
            border-radius: 0.65rem;
            padding: 0.7rem 0.85rem;
            font-size: 0.78rem;
            line-height: 1.8;
            margin-bottom: 0.9rem;
        }

        .kpa-mp-alert i { margin-top: 0.25rem; }

        /* Package select */
        .kp-mp-package-label {
            display: block;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--mp-muted);
            margin-bottom: 0.4rem;
        }

        .kp-mp-select {
            width: 100%;
            border: 1.5px solid var(--mp-line-strong);
            background: #fff;
            border-radius: 0.6rem;
            padding: 0.55rem 0.65rem;
            font-size: 0.8rem;
            font-family: inherit;
            color: var(--mp-text);
            outline: none;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }

        .kp-mp-select:focus {
            border-color: var(--mp-green);
            box-shadow: 0 0 0 3px rgb(29 89 72 / 0.13);
        }

        .kp-mp-select:disabled {
            background: var(--mp-bg);
            color: #9AA59B;
            cursor: not-allowed;
        }

        .kp-mp-package-card { padding: 0.95rem 1rem 1rem; }

        .kp-mp-side-title {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.86rem;
            font-weight: 800;
            margin-bottom: 0.75rem;
        }

        .kp-mp-side-title i { color: var(--mp-gold); }

        /* Total card */
        .kp-mp-total-card {
            overflow: hidden;
            border-color: #C9DAD2;
            background: linear-gradient(180deg, #F3F8F6 0%, #FFFFFF 100%);
        }

        .kp-mp-total-head {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.8rem 1rem;
            background: var(--mp-green);
            color: #fff;
            font-size: 0.88rem;
            font-weight: 800;
        }

        .kp-mp-total-head i { color: var(--mp-gold-light); }

        .kp-mp-total-body { padding: 0.9rem 1rem 1rem; }

        .kp-mp-total-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.65rem;
            font-size: 0.78rem;
            color: var(--mp-muted);
            padding: 0.22rem 0;
            line-height: 1.8;
        }

        .kp-mp-total-row strong {
            font-size: 0.8rem;
            font-weight: 800;
            color: var(--mp-text);
            direction: ltr;
            unicode-bidi: embed;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .kp-mp-total-row.is-discount strong { color: var(--mp-gold-deep); }

        .kp-mp-total-divider {
            border-top: 1px dashed #D2E0D9;
            margin: 0.55rem 0;
        }

        .kp-mp-total-grand {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.65rem;
            font-size: 0.9rem;
            font-weight: 800;
            color: var(--mp-green-dark);
        }

        .kp-mp-total-grand strong {
            font-size: 1.18rem;
            font-weight: 900;
            color: var(--mp-green-dark);
            direction: ltr;
            unicode-bidi: embed;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .kp-mp-total-note {
            font-size: 0.66rem;
            color: var(--mp-muted);
            line-height: 1.8;
            margin-top: 0.55rem;
            text-align: center;
        }

        .kp-mp-cta {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            width: 100%;
            margin-top: 0.75rem;
            padding: 0.68rem 0.8rem;
            border-radius: 0.6rem;
            border: 1.5px solid var(--mp-green);
            background: #fff;
            color: var(--mp-green);
            font-size: 0.78rem;
            font-weight: 800;
            font-family: inherit;
            text-decoration: none;
            transition: all 0.18s ease;
        }

        .kp-mp-cta--outline {
            background: #fff;
            color: var(--mp-green-dark, #042530);
            border: 1.5px solid var(--mp-green, #076E57);
        }

        .kp-mp-cta--outline:hover {
            background: var(--mp-green-soft, #EDF4F0);
            color: var(--mp-green-dark, #042530);
        }

        button.kp-mp-cta {
            font-family: inherit;
            cursor: pointer;
            border: 0;
        }

        .kp-mp-cta:hover {
            background: var(--mp-green);
            color: #fff;
        }

        /* Options (counters) */
        .kp-mp-options { display: flex; flex-direction: column; gap: 0.6rem; }

        .kp-mp-option {
            border: 1px solid var(--mp-line);
            border-radius: 0.65rem;
            padding: 0.7rem 0.75rem;
            background: #fff;
            transition: border-color 0.16s ease;
        }

        .kp-mp-option:hover { border-color: var(--mp-line-strong); }

        .kp-mp-option.is-disabled {
            background: #FAFBF9;
            border-style: dashed;
        }

        .kp-mp-option-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
        }

        .kp-mp-option-name {
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1.7;
        }

        .kp-mp-option-select { width: 76px; flex: 0 0 76px; padding-left: 0.35rem; padding-right: 0.35rem; text-align: center; }

        .kp-mp-stepper {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            flex: 0 0 auto;
        }

        .kp-mp-step-btn {
            width: 1.9rem;
            height: 1.9rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--mp-line-strong);
            border-radius: 0.5rem;
            background: #fff;
            color: var(--mp-text);
            font-size: 0.68rem;
            cursor: pointer;
            transition: all 0.16s ease;
        }

        .kp-mp-step-btn:hover:not(:disabled) {
            border-color: var(--mp-green);
            color: var(--mp-green);
            background: var(--mp-green-soft);
        }

        .kp-mp-step-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .kp-mp-option-hint {
            font-size: 0.65rem;
            color: var(--mp-muted);
            line-height: 1.8;
            margin-top: 0.3rem;
        }

        .kp-mp-option-price-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.6rem;
            margin-top: 0.3rem;
            padding-top: 0.35rem;
            border-top: 1px dashed var(--mp-line);
            font-size: 0.72rem;
            color: var(--mp-muted);
        }

        .kp-mp-option-price-row strong {
            font-size: 0.78rem;
            font-weight: 800;
            color: var(--mp-green);
            direction: ltr;
            unicode-bidi: embed;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        /* Install notes */
        .kp-mp-install { padding: 1rem; }

        .kp-mp-install-title {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.84rem;
            font-weight: 800;
            margin-bottom: 0.55rem;
        }

        .kp-mp-install-title i { color: var(--mp-gold); }

        .kp-mp-install ul {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }

        .kp-mp-install li {
            position: relative;
            padding-right: 1rem;
            font-size: 0.7rem;
            line-height: 2;
            color: var(--mp-muted);
        }

        .kp-mp-install li::before {
            content: '';
            position: absolute;
            right: 0;
            top: 0.8rem;
            width: 0.4rem;
            height: 0.4rem;
            border-radius: 9999px;
            background: var(--mp-gold);
        }

        /* Empty */
        .kp-mp-empty {
            text-align: center;
            padding: 3rem 1.5rem;
            color: var(--mp-muted);
        }

        .kp-mp-empty i {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 50%;
            background: #FBF4E3;
            color: var(--mp-gold);
            font-size: 1.3rem;
            margin-bottom: 0.75rem;
        }

        /* Modal */
        .kp-mp-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 90;
            background: rgb(18 36 29 / 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .kp-mp-modal {
            width: 100%;
            max-width: 26rem;
            background: #fff;
            border: 1px solid var(--mp-line);
            border-radius: 1rem;
            box-shadow: 0 16px 40px -12px rgb(18 36 29 / 0.35);
            padding: 1.1rem 1.2rem 1.2rem;
            animation: kp-mp-pop 0.22s ease;
        }

        @keyframes kp-mp-pop {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .kp-mp-modal-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--mp-text);
            margin: 0 0 0.6rem;
        }

        .kp-mp-modal-title i { color: var(--mp-gold-deep); }

        .kp-mp-modal-list {
            list-style: none;
            margin: 0 0 0.9rem;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .kp-mp-modal-list li {
            font-size: 0.78rem;
            font-weight: 700;
            line-height: 1.9;
            color: var(--mp-text);
            background: var(--mp-bg);
            border: 1px solid var(--mp-line);
            border-radius: 0.55rem;
            padding: 0.35rem 0.65rem;
        }

        .kp-mp-modal-close {
            width: 100%;
            padding: 0.6rem 0.8rem;
            border: none;
            border-radius: 0.6rem;
            background: var(--mp-green);
            color: #fff;
            font-size: 0.8rem;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.16s ease;
        }

        .kp-mp-modal-close:hover { background: var(--mp-green-dark); }

        .kp-mp-mobile-spacer { display: none; }

        /* Responsive */
        @media (max-width: 1279px) {
            .kpa-mp-grid { grid-template-columns: 280px minmax(0, 1fr) 280px; gap: 1rem; }
        }

        @media (max-width: 1023px) {
            .kpa-mp-grid { grid-template-columns: minmax(0, 1fr); }
            .kpa-mp-sidebar { order: 1; align-self: auto; }
            .kpa-mp-systems { order: 2; }
            .kpa-mp-options-col { order: 3; }
            .kpa-mp-sidebar-inner { position: static; }
            .kp-mp-total-card {
                position: fixed;
                z-index: 60;
                right: 0;
                left: 0;
                bottom: 0;
                border-radius: 0;
                border-width: 1px 0 0 0;
                background: #fff;
                box-shadow: 0 -10px 30px -12px rgb(18 36 29 / 0.3);
            }
            .kp-mp-total-head { display: none; }
            .kp-mp-total-body {
                padding: 0.6rem 1rem calc(0.6rem + env(safe-area-inset-bottom));
                max-width: 72rem;
                margin: 0 auto;
            }
            .kp-mp-total-row { font-size: 0.68rem; padding: 0.1rem 0; }
            .kp-mp-total-row strong { font-size: 0.7rem; }
            .kp-mp-total-divider { margin: 0.3rem 0; }
            .kp-mp-total-grand { font-size: 0.78rem; }
            .kp-mp-total-grand strong { font-size: 1rem; }
            .kp-mp-total-note { display: none; }
            .kp-mp-cta { display: none; }
            .kp-mp-mobile-spacer { display: block; height: 8.5rem; }
        }

        @media (max-width: 520px) {
            .kpa-mp-panel-body { padding: 0.6rem; }
            .kpa-mp-item { padding: 0.58rem 0.6rem; gap: 0.55rem; }
            .kpa-mp-item-name { font-size: 0.8rem; }
            .kpa-mp-item-price { font-size: 0.72rem; }
            .kp-mp-option-select { width: 68px; flex-basis: 68px; }
            .kp-mp-total-row .kp-mp-discount-label {
                max-width: 60%;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
        }
    </style>

    @if(session('success'))
        <div class="kpa-flash-item kpa-flash-item--success mb-6">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="kpa-flash-item kpa-flash-item--error mb-6">{{ session('error') }}</div>
    @endif

    @if($plans->isEmpty() || !$plan)
        <div class="kpa-mp-card kp-mp-empty">
            <i class="fas fa-calculator"></i>
            <p>طرح قیمت‌گذاری برای این نرم‌افزار تعریف نشده است.</p>
        </div>
    @else
        @if($plans->count() > 1)
            <div class="kpa-mp-plan-tabs">
                @foreach($plans as $tabPlan)
                    <button type="button"
                            wire:key="plan-tab-{{ $tabPlan->id }}"
                            wire:click="switchPlan({{ $tabPlan->id }})"
                            class="kpa-mp-plan-tab {{ $plan->id === $tabPlan->id ? 'is-active' : '' }}">
                        {{ $tabPlan->name }}
                    </button>
                @endforeach
            </div>
        @endif

        @if(isset($validationErrors['general']) || isset($validationErrors['module_selection']))
            <div class="kpa-mp-alert" role="alert">
                <i class="fas fa-triangle-exclamation"></i>
                <span>{{ $validationErrors['module_selection'][0] ?? $validationErrors['general'] }}</span>
            </div>
        @endif

        <div class="kpa-mp-grid">
            <!-- Sidebar: package + total -->
            <aside class="kpa-mp-sidebar">
                <div class="kpa-mp-sidebar-inner">
                    <div class="kpa-mp-card kp-mp-package-card">
                        <div class="kp-mp-side-title">
                            <i class="fas fa-box-open"></i>
                            انتخاب بسته نرم‌افزاری
                        </div>
                        <label class="kp-mp-package-label" for="kp-mp-package-selector">بسته خود را انتخاب کنید</label>
                        <select id="kp-mp-package-selector"
                                class="kp-mp-select"
                                wire:key="package-selector-{{ $plan->id }}"
                                wire:change="applyPackage($event.target.value)">
                            <option value="">بسته خود را انتخاب کنید</option>
                            @foreach($packages as $package)
                                <option value="{{ $package->id }}" @selected((int) $packageId === (int) $package->id)>
                                    {{ $package->name }}
                                </option>
                            @endforeach
                        </select>
                        @if($packages->isEmpty())
                            <p class="kp-mp-option-hint mt-2">برای این طرح بسته‌ای تعریف نشده است؛ سیستم‌ها را به‌صورت دستی انتخاب کنید.</p>
                        @endif
                    </div>

                    <div class="kpa-mp-card kp-mp-total-card">
                        <div class="kp-mp-total-head">
                            <i class="fas fa-receipt"></i>
                            قیمت نهایی
                        </div>
                        <div class="kp-mp-total-body">
                            <div class="kp-mp-total-row">
                                <span>قیمت کل:</span>
                                <strong>{{ number_format((float) ($calculation['subtotal'] ?? 0), 0) }} {{ $calculation['currency'] ?? $plan->currency }}</strong>
                            </div>

                            @php $compositionRule = $calculation['composition_discount_rule'] ?? null; @endphp
                            @if((float) ($calculation['composition_discount'] ?? 0) > 0 && is_array($compositionRule))
                                <div class="kp-mp-total-row is-discount">
                                    <span class="kp-mp-discount-label">
                                        {{ $compositionRule['label'] ?: 'تخفیف' }}
                                        @if((int) ($compositionRule['percent'] ?? 0) > 0)
                                            ({{ (int) $compositionRule['percent'] }}٪)
                                        @endif:
                                    </span>
                                    <strong>-{{ number_format((float) $calculation['composition_discount'], 0) }} {{ $calculation['currency'] ?? $plan->currency }}</strong>
                                </div>
                            @endif

                            @if((float) ($calculation['period_discount'] ?? 0) > 0)
                                <div class="kp-mp-total-row is-discount">
                                    <span class="kp-mp-discount-label">تخفیف دوره اشتراک:</span>
                                    <strong>-{{ number_format((float) $calculation['period_discount'], 0) }} {{ $calculation['currency'] ?? $plan->currency }}</strong>
                                </div>
                            @endif

                            @if((float) ($calculation['discount_amount'] ?? 0) > 0)
                                <div class="kp-mp-total-row is-discount">
                                    <span class="kp-mp-discount-label">کد تخفیف</span>
                                    <strong>-{{ number_format((float) $calculation['discount_amount'], 0) }}</strong>
                                </div>
                            @endif

                            <div class="kp-mp-total-row">
                                <span>مالیات و عوارض:</span>
                                <strong>{{ number_format((float) ($calculation['tax_amount'] ?? 0), 0) }} {{ $calculation['currency'] ?? $plan->currency }}</strong>
                            </div>

                            <div class="kp-mp-total-divider"></div>

                            <div class="kp-mp-total-grand">
                                <span>جمع کل:</span>
                                <strong>{{ number_format((float) ($calculation['total'] ?? 0), 0) }} {{ $calculation['currency'] ?? $plan->currency }}</strong>
                            </div>

                            <div class="kp-mp-total-note">
                                مبالغ به {{ $calculation['currency'] ?? $plan->currency }} نمایش داده می‌شوند و با هر تغییر به‌صورت لحظه‌ای به‌روزرسانی می‌شوند.
                            </div>

                            <button type="button"
                                    class="kp-mp-cta"
                                    wire:click="proceedToCheckout"
                                    wire:loading.attr="disabled"
                                    wire:target="proceedToCheckout">
                                @if(in_array(($uiMode ?? 'public'), ['phone_quote', 'marketer'], true))
                                    <span wire:loading.remove wire:target="proceedToCheckout"><i class="fas fa-check"></i> تأیید انتخاب برای پیش‌فاکتور</span>
                                    <span wire:loading wire:target="proceedToCheckout"><i class="fas fa-spinner fa-spin"></i> در حال ثبت…</span>
                                @else
                                    <span wire:loading.remove wire:target="proceedToCheckout"><i class="fas fa-lock"></i> ثبت سفارش و پرداخت</span>
                                    <span wire:loading wire:target="proceedToCheckout"><i class="fas fa-spinner fa-spin"></i> در حال انتقال…</span>
                                @endif
                            </button>

                            @if(! in_array(($uiMode ?? 'public'), ['phone_quote', 'marketer'], true))
                                <a href="{{ route('contact') }}" class="kp-mp-cta kp-mp-cta--outline">
                                    <i class="fas fa-headset"></i>
                                    درخواست مشاوره خرید
                                </a>
                            @endif
                        </div>
                    </div>

                    @if(! in_array(($uiMode ?? 'public'), ['phone_quote', 'marketer'], true))
                        @include('livewire.public.partials.instant-proforma-form', ['variant' => 'module'])
                    @endif
                </div>
            </aside>

            <!-- Systems & subsystems -->
            <div class="kpa-mp-systems">
                @foreach($groupedModules as $category => $modules)
                    @if($category === 'system' || $category === 'subsystem')
                        <section class="kpa-mp-card kpa-mp-panel">
                            <div class="kpa-mp-panel-head">
                                <h3 class="kpa-mp-panel-title">
                                    <i class="fas {{ $category === 'system' ? 'fa-server' : ($category === 'subsystem' ? 'fa-sitemap' : 'fa-puzzle-piece') }}"></i>
                                    {{ $categories[$category] ?? $category }}
                                </h3>
                                <span class="kpa-mp-panel-count">{{ count($modules) }} مورد</span>
                            </div>
                            <div class="kpa-mp-panel-body">
                                @include('livewire.public.partials.pricing-module-items', ['modules' => $modules])
                            </div>
                        </section>
                    @endif
                @endforeach
            </div>

            <!-- Optional features & counters -->
            <div class="kpa-mp-options-col">
                @if(!empty($groupedModules['optional_feature']))
                    <section class="kpa-mp-card kpa-mp-panel">
                        <div class="kpa-mp-panel-head">
                            <h3 class="kpa-mp-panel-title">
                                <i class="fas fa-puzzle-piece"></i>
                                {{ $categories['optional_feature'] ?? 'امکانات جانبی' }}
                            </h3>
                            <span class="kpa-mp-panel-count">{{ count($groupedModules['optional_feature']) }} مورد</span>
                        </div>
                        <div class="kpa-mp-panel-body">
                            @include('livewire.public.partials.pricing-module-items', ['modules' => $groupedModules['optional_feature']])
                        </div>
                    </section>
                @endif

                @if(count($options) > 0)
                    <section class="kpa-mp-card kpa-mp-panel">
                        <div class="kpa-mp-panel-head">
                            <h3 class="kpa-mp-panel-title">
                                <i class="fas fa-sliders-h"></i>
                                امکانات جانبی
                            </h3>
                            <span class="kpa-mp-panel-count">{{ count($options) }} مورد</span>
                        </div>
                        <div class="kpa-mp-panel-body">
                            <div class="kp-mp-options">
                                @foreach($options as $option)
                                    @php
                                        $optionId = (int) $option->id;
                                        $details = $calculation['option_details'][$optionId] ?? null;
                                        $available = $details['available'] ?? true;
                                        $quantity = (int) ($optionQuantities[$optionId] ?? 0);
                                        $unitPrice = $details['unit_price'] ?? (float) $option->effectiveUnitPrice();
                                        $listPrice = $details['list_price'] ?? (float) $option->unit_price;
                                        $optionDiscountPercent = (int) ($details['discount_percent'] ?? $option->discount_percent ?? 0);
                                        $lineTotal = $details['line_total'] ?? 0;
                                    @endphp
                                    <div wire:key="option-{{ $optionId }}" class="kp-mp-option {{ $available ? '' : 'is-disabled' }}">
                                        <div class="kp-mp-option-top">
                                            <div class="kp-mp-option-name">{{ $option->name }}</div>
                                            <div class="kp-mp-stepper" role="group" aria-label="تغییر تعداد {{ $option->name }}">
                                                <button type="button"
                                                        class="kp-mp-step-btn"
                                                        wire:click="incrementOption({{ $optionId }})"
                                                        wire:loading.attr="disabled"
                                                        aria-label="افزایش {{ $option->name }}"
                                                        @disabled(!$available || $quantity >= (int) $option->max_quantity)>
                                                    <i class="fas fa-plus" aria-hidden="true"></i>
                                                </button>
                                                <select class="kp-mp-select kp-mp-option-select"
                                                        wire:key="option-select-{{ $optionId }}"
                                                        aria-label="{{ $option->name }}"
                                                        @disabled(!$available)
                                                        wire:change="setOptionQuantity({{ $optionId }}, $event.target.value)">
                                                    @for($n = 0; $n <= (int) $option->max_quantity; $n++)
                                                        <option value="{{ $n }}" @selected($quantity === $n)>{{ $n }}</option>
                                                    @endfor
                                                </select>
                                                <button type="button"
                                                        class="kp-mp-step-btn"
                                                        wire:click="decrementOption({{ $optionId }})"
                                                        wire:loading.attr="disabled"
                                                        aria-label="کاهش {{ $option->name }}"
                                                        @disabled(!$available || $quantity <= (int) $option->min_quantity)>
                                                    <i class="fas fa-minus" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="kp-mp-option-hint">{{ $option->name }} پیش فرض : {{ (int) $option->default_quantity }}</div>
                                        @if(!$available)
                                            <div class="kp-mp-option-hint" style="color: var(--mp-gold-deep);">
                                                برای فعال‌سازی، ابتدا «{{ $details['required_module'] ?? 'ماژول مرتبط' }}» را انتخاب کنید.
                                            </div>
                                        @endif
                                        <div class="kp-mp-option-price-row">
                                            <span>قیمت {{ $option->unit_label }}</span>
                                            <strong>
                                                @if($optionDiscountPercent > 0 && ! $option->isSystemSumMultiplier())
                                                    <span style="display:block;font-size:0.72rem;color:#9AA59B;text-decoration:line-through;font-weight:600;">
                                                        {{ number_format((float) $listPrice, 0) }} {{ $calculation['currency'] ?? $plan->currency }}
                                                    </span>
                                                    قیمت: {{ number_format((float) $unitPrice, 0) }} {{ $calculation['currency'] ?? $plan->currency }}
                                                    <span style="display:block;font-size:0.68rem;color:#076E57;font-weight:700;">{{ $optionDiscountPercent }}٪ تخفیف</span>
                                                @elseif($optionDiscountPercent > 0)
                                                    قیمت: {{ number_format((float) $unitPrice, 0) }} {{ $calculation['currency'] ?? $plan->currency }}
                                                    <span style="display:block;font-size:0.68rem;color:#076E57;font-weight:700;">{{ $optionDiscountPercent }}٪ تخفیف</span>
                                                @else
                                                    قیمت: {{ number_format((float) $unitPrice, 0) }} {{ $calculation['currency'] ?? $plan->currency }}
                                                @endif
                                            </strong>
                                        </div>
                                        @if($quantity > 0)
                                            <div class="kp-mp-option-price-row">
                                                <span>جمع {{ $option->unit_label }}</span>
                                                <strong>{{ number_format((float) $lineTotal, 0) }} {{ $calculation['currency'] ?? $plan->currency }}</strong>
                                            </div>
                                        @endif
                                        @if($option->isSystemSumMultiplier())
                                            <div class="kp-mp-option-hint">قیمت هر {{ $option->unit_label }} از جمع قیمت سیستم‌های اصلی انتخاب‌شده محاسبه می‌شود.</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif

                <section class="kpa-mp-card kpa-mp-panel">
                    <div class="kp-mp-install">
                        <div class="kp-mp-install-title">
                            <i class="fas fa-screwdriver-wrench"></i>
                            توضیحات
                        </div>
                        <ul>
                            <li>خدمات نصب نسخه تک‌کاربره توسط شرکت کویر پرداز ارگ ارائه می‌شود و هزینه آن 40,000,000 ریال است. در صورت نصب در خارج از شهر، هزینه رفت‌وآمد بر عهده مشتری خواهد بود.</li>
                            <li>خدمات نصب در محیط شبکه توسط شرکت کویر پرداز ارگ ارائه می‌شود. هزینه نصب روی یک کامپیوتر 50,000,000 ریال است و به ازای نصب روی هر کامپیوتر اضافه، مبلغ 5,000,000 ریال به هزینه فوق افزوده می‌شود. در صورت نصب در خارج از شهر، هزینه رفت‌وآمد بر عهده مشتری خواهد بود.</li>
                            <li>خدمات نصب و ارائه خدمات در محل توسط شرکت کویر پرداز ارگ و به‌صورت ساعتی انجام می‌شود. هزینه این خدمات به ازای هر ساعت 20,000,000 ریال است.</li>
                        </ul>
                    </div>
                </section>
            </div>

        </div>

        <div class="kp-mp-mobile-spacer" aria-hidden="true"></div>
    @endif

    @if($showPrerequisiteModal)
        <div class="kp-mp-modal-backdrop" wire:click="closePrerequisiteModal" role="dialog" aria-modal="true" aria-label="{{ $prerequisiteModalTitle }}">
            <div class="kp-mp-modal" wire:click.stop>
                <h4 class="kp-mp-modal-title">
                    <i class="fas fa-circle-info"></i>
                    {{ $prerequisiteModalTitle }}
                </h4>
                <ul class="kp-mp-modal-list">
                    @foreach($prerequisiteMissing as $missingItem)
                        <li wire:key="prereq-{{ $loop->index }}">{{ $missingItem }}</li>
                    @endforeach
                </ul>
                <button type="button" class="kp-mp-modal-close" wire:click="closePrerequisiteModal">متوجه شدم</button>
            </div>
        </div>
    @endif
</div>
