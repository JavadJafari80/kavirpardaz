<div class="kpa-ds" dir="rtl">
    <style>
        .kpa-ds {
            --ds-green: var(--kpa-green, #1D5948);
            --ds-green-dark: var(--kpa-green-dark, #123D32);
            --ds-green-soft: var(--kpa-green-soft, #EDF4F0);
            --ds-gold: var(--kpa-gold, #C8A24A);
            --ds-gold-soft: var(--kpa-gold-soft, #FBF4E3);
            --ds-border: var(--kpa-border, #E5E9E4);
            --ds-muted: var(--kpa-muted, #758078);
            --ds-text: var(--kpa-text, #202923);
            --ds-danger: var(--kpa-danger, #B3261E);
            --ds-radius: 0.75rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            color: var(--ds-text);
            font-family: var(--kpa-font, 'Vazirmatn', sans-serif);
        }

        .kpa-ds-steps {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
            background: #fff;
            border: 1px solid var(--ds-border);
            border-radius: var(--ds-radius);
            padding: 0.75rem 1rem;
        }

        .kpa-ds-step {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.82rem;
            color: var(--ds-muted);
            font-weight: 600;
            white-space: nowrap;
        }

        .kpa-ds-step i {
            width: 1.4rem;
            height: 1.4rem;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            background: var(--ds-green-soft);
            color: var(--ds-green);
        }

        .kpa-ds-step.is-done i {
            background: var(--ds-green);
            color: #fff;
        }

        .kpa-ds-step-sep {
            color: var(--ds-border);
            font-size: 0.7rem;
        }

        .kpa-ds-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 300px;
            gap: 1.5rem;
            align-items: start;
        }

        .kpa-ds-main {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            min-width: 0;
        }

        .kpa-ds-panel {
            background: #fff;
            border: 1px solid var(--ds-border);
            border-radius: var(--ds-radius);
            overflow: hidden;
        }

        .kpa-ds-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.9rem 1.1rem;
            background: linear-gradient(180deg, #fff, var(--kpa-surface-alt, #FBFCFA));
            border-bottom: 1px solid var(--ds-border);
        }

        .kpa-ds-panel-title {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            font-weight: 800;
            font-size: 0.95rem;
            color: var(--ds-green-dark);
        }

        .kpa-ds-panel-title i {
            color: var(--ds-gold);
            font-size: 1rem;
        }

        .kpa-ds-panel-hint {
            font-size: 0.78rem;
            color: var(--ds-muted);
        }

        .kpa-ds-panel-body {
            padding: 1.1rem;
        }

        .kpa-ds-versions {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 0.6rem;
        }

        .kpa-ds-version {
            border: 1.5px solid var(--ds-border);
            border-radius: var(--ds-radius);
            padding: 0.7rem 0.8rem;
            text-align: center;
            cursor: pointer;
            background: #fff;
            transition: border-color .15s ease, background .15s ease, transform .15s ease;
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--ds-text);
            overflow: hidden;
        }

        .kpa-ds-version__thumb {
            width: 100%;
            aspect-ratio: 16 / 10;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 0.45rem;
            display: block;
            background: #eef2f7;
        }

        .kpa-ds-version:hover {
            border-color: var(--ds-green);
            transform: translateY(-1px);
        }

        .kpa-ds-version.is-active {
            border-color: var(--ds-green);
            background: var(--ds-green-soft);
            color: var(--ds-green-dark);
        }

        .kpa-ds-version small {
            display: block;
            font-weight: 500;
            color: var(--ds-muted);
            font-size: 0.7rem;
            margin-top: 0.25rem;
        }

        .kpa-ds-levels {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.75rem;
        }

        .kpa-ds-level {
            position: relative;
            border: 1.5px solid var(--ds-border);
            border-radius: var(--ds-radius);
            padding: 1rem;
            cursor: pointer;
            background: #fff;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .kpa-ds-level:hover {
            border-color: var(--ds-green);
        }

        .kpa-ds-level.is-active {
            border-color: var(--ds-green);
            box-shadow: 0 0 0 3px var(--ds-green-soft);
        }

        .kpa-ds-level-name {
            font-weight: 800;
            color: var(--ds-green-dark);
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .kpa-ds-level-check {
            width: 1.3rem;
            height: 1.3rem;
            border-radius: 50%;
            border: 1.5px solid var(--ds-border);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            color: transparent;
        }

        .kpa-ds-level.is-active .kpa-ds-level-check {
            background: var(--ds-green);
            border-color: var(--ds-green);
            color: #fff;
        }

        .kpa-ds-level-desc {
            font-size: 0.78rem;
            color: var(--ds-muted);
            margin-top: 0.4rem;
            min-height: 2.2rem;
        }

        .kpa-ds-level-price {
            margin-top: 0.6rem;
            font-weight: 800;
            color: var(--ds-green-dark);
            direction: ltr;
            text-align: right;
        }

        .kpa-ds-level-price small {
            font-weight: 600;
            color: var(--ds-muted);
            font-size: 0.72rem;
            direction: rtl;
            display: inline-block;
        }

        .kpa-ds-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.7rem;
            font-weight: 700;
            border-radius: 999px;
            padding: 0.2rem 0.6rem;
            background: var(--ds-gold-soft);
            color: var(--kpa-gold-deep, #8A6B2E);
        }

        .kpa-ds-alert {
            border-radius: var(--ds-radius);
            border: 1px solid #F2C4C0;
            background: #FDF1F0;
            color: var(--ds-danger);
            padding: 0.8rem 1rem;
            font-size: 0.85rem;
            display: flex;
            gap: 0.5rem;
            align-items: flex-start;
        }

        .kpa-ds-items {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .kpa-ds-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border: 1.5px solid var(--ds-border);
            border-radius: var(--ds-radius);
            padding: 0.7rem 0.9rem;
            cursor: pointer;
            background: #fff;
            transition: border-color .15s ease, background .15s ease;
        }

        .kpa-ds-item:hover {
            border-color: var(--ds-green);
        }

        .kpa-ds-item.is-selected {
            border-color: var(--ds-green);
            background: var(--ds-green-soft);
        }

        .kpa-ds-item.is-required {
            cursor: default;
            background: var(--ds-green-soft);
            border-style: solid;
        }

        .kpa-ds-item-check {
            width: 1.35rem;
            height: 1.35rem;
            border-radius: 0.4rem;
            border: 1.5px solid var(--ds-border-strong, #D3DACF);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.75rem;
            color: transparent;
            background: #fff;
        }

        .kpa-ds-item.is-selected .kpa-ds-item-check,
        .kpa-ds-item.is-required .kpa-ds-item-check {
            background: var(--ds-green);
            border-color: var(--ds-green);
            color: #fff;
        }

        .kpa-ds-item-main {
            flex: 1;
            min-width: 0;
        }

        .kpa-ds-item-name {
            display: block;
            font-weight: 700;
            font-size: 0.9rem;
            line-height: 1.4;
            word-break: break-word;
        }

        .kpa-ds-item-desc {
            display: block;
            font-size: 0.75rem;
            color: var(--ds-muted);
            margin-top: 0.15rem;
            line-height: 1.5;
            word-break: break-word;
        }

        .kpa-ds-item-price {
            font-weight: 800;
            color: var(--ds-green-dark);
            white-space: nowrap;
            direction: ltr;
        }

        .kpa-ds-item-price small {
            direction: rtl;
            display: inline-block;
            color: var(--ds-muted);
            font-weight: 600;
        }

        .kpa-ds-item-note {
            font-size: 0.7rem;
            color: var(--ds-muted);
            background: var(--ds-green-soft);
            border-radius: 999px;
            padding: 0.15rem 0.55rem;
            white-space: nowrap;
        }

        .kpa-ds-qty {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            flex-shrink: 0;
        }

        .kpa-ds-qty button {
            width: 1.9rem;
            height: 1.9rem;
            border-radius: 0.55rem;
            border: 1px solid var(--ds-border-strong, #D3DACF);
            background: #fff;
            color: var(--ds-green-dark);
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .kpa-ds-qty button:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        .kpa-ds-qty output {
            min-width: 2.4rem;
            text-align: center;
            font-weight: 800;
            direction: ltr;
        }

        .kpa-ds-option-row {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border: 1px solid var(--ds-border);
            border-radius: var(--ds-radius);
            padding: 0.75rem 0.9rem;
            background: #fff;
            min-width: 0;
        }

        .kpa-ds-option-row.is-locked {
            background: var(--kpa-surface-alt, #FBFCFA);
        }

        .kpa-ds-option-meta {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.65rem;
            flex: 0 0 auto;
            min-width: 0;
        }

        .kpa-ds-option-list {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }

        .kpa-ds-summary {
            background: #fff;
            border: 1px solid var(--ds-border);
            border-radius: var(--ds-radius);
            overflow: hidden;
            position: sticky;
            top: 5.5rem;
        }

        .kpa-ds-summary-head {
            background: linear-gradient(135deg, var(--ds-green-dark), var(--ds-green));
            color: #fff;
            padding: 0.9rem 1.1rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .kpa-ds-summary-head i {
            color: var(--ds-gold);
        }

        .kpa-ds-summary-body {
            padding: 0.9rem 1.1rem;
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
            max-height: 320px;
            overflow-y: auto;
        }

        .kpa-ds-line {
            display: flex;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.82rem;
            color: var(--ds-muted);
        }

        .kpa-ds-line strong {
            color: var(--ds-text);
            font-weight: 700;
            direction: ltr;
            white-space: nowrap;
        }

        .kpa-ds-line strong small {
            direction: rtl;
            display: inline-block;
            font-weight: 600;
        }

        .kpa-ds-totals {
            padding: 0.9rem 1.1rem;
            border-top: 1px dashed var(--ds-border-strong, #D3DACF);
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
            background: var(--kpa-surface-alt, #FBFCFA);
        }

        .kpa-ds-totals .kpa-ds-line {
            font-size: 0.85rem;
        }

        .kpa-ds-grand {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 800;
            color: var(--ds-green-dark);
            font-size: 1.05rem;
        }

        .kpa-ds-grand strong {
            direction: ltr;
        }

        .kpa-ds-grand strong small {
            direction: rtl;
            display: inline-block;
        }

        .kpa-ds-note {
            font-size: 0.72rem;
            color: var(--ds-muted);
            line-height: 1.7;
        }

        .kpa-ds-cta {
            display: block;
            text-align: center;
            background: var(--ds-green);
            color: #fff;
            font-weight: 800;
            padding: 0.8rem 1rem;
            border-radius: 0.7rem;
            text-decoration: none;
            transition: background .15s ease;
        }

        .kpa-ds-cta:hover {
            background: var(--ds-green-dark);
            color: #fff;
        }

        .kpa-ds-cta--outline {
            background: #fff;
            color: var(--ds-green-dark);
            border: 1.5px solid var(--ds-green);
        }

        .kpa-ds-cta--outline:hover {
            background: var(--ds-green-soft);
            color: var(--ds-green-dark);
        }

        button.kpa-ds-cta {
            font-family: inherit;
            cursor: pointer;
            border: 0;
        }

        .kpa-ds-empty {
            text-align: center;
            color: var(--ds-muted);
            font-size: 0.85rem;
            padding: 1.2rem;
        }

        .kpa-ds-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(18, 61, 50, .55);
            z-index: 90;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .kpa-ds-modal {
            background: #fff;
            border-radius: var(--kpa-radius-lg, 1rem);
            max-width: 420px;
            width: 100%;
            padding: 1.4rem;
            box-shadow: var(--kpa-shadow-lg, 0 18px 50px rgba(0,0,0,.18));
        }

        .kpa-ds-modal h4 {
            font-weight: 800;
            color: var(--ds-green-dark);
            margin-bottom: 0.6rem;
        }

        .kpa-ds-modal p {
            font-size: 0.85rem;
            color: var(--ds-muted);
            line-height: 1.9;
        }

        .kpa-ds-modal button {
            margin-top: 1rem;
            background: var(--ds-green);
            color: #fff;
            border-radius: 0.6rem;
            padding: 0.5rem 1.2rem;
            font-weight: 700;
        }

        .kpa-ds-mobile-spacer {
            display: none;
        }

        @media (max-width: 1023px) {
            .kpa-ds-grid {
                grid-template-columns: 1fr;
            }

            .kpa-ds-summary {
                position: static;
            }

            .kpa-ds-summary-body {
                max-height: none;
            }

            .kpa-ds-summary-head,
            .kpa-ds-note,
            .kpa-ds-summary .kpa-ds-cta {
                display: none;
            }

            .kpa-ds-totals {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                z-index: 60;
                background: #fff;
                border-top: 1px solid var(--ds-border);
                box-shadow: 0 -8px 24px rgba(18, 61, 50, .12);
                padding-bottom: calc(0.9rem + env(safe-area-inset-bottom));
                margin: 0;
            }

            .kpa-ds-mobile-spacer {
                display: block;
                height: 5.5rem;
            }
        }

        @media (max-width: 720px) {
            .kpa-ds-panel-head {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.35rem;
            }

            .kpa-ds-panel-hint {
                line-height: 1.5;
            }

            .kpa-ds-item {
                flex-wrap: wrap;
                align-items: flex-start;
                row-gap: 0.45rem;
            }

            .kpa-ds-item-main {
                flex: 1 1 calc(100% - 2.2rem);
            }

            .kpa-ds-item-price {
                width: 100%;
                order: 3;
                padding-inline-start: 2.1rem;
                font-size: 0.85rem;
            }

            .kpa-ds-item-note {
                order: 4;
                white-space: normal;
                line-height: 1.4;
                border-radius: 0.55rem;
                margin-inline-start: 2.1rem;
            }

            .kpa-ds-option-row {
                flex-direction: column;
                align-items: stretch;
                gap: 0.7rem;
                padding: 0.85rem;
            }

            .kpa-ds-option-meta {
                width: 100%;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 0.55rem;
                padding-top: 0.55rem;
                border-top: 1px dashed var(--ds-border);
            }

            .kpa-ds-option-meta .kpa-ds-item-price {
                width: auto;
                order: 0;
                padding-inline-start: 0;
                font-size: 0.82rem;
            }

            .kpa-ds-option-meta .kpa-ds-item-note {
                order: 0;
                margin-inline-start: 0;
                max-width: 100%;
            }

            .kpa-ds-qty {
                margin-inline-start: auto;
            }

            .kpa-ds-qty button {
                width: 2.15rem;
                height: 2.15rem;
            }
        }

        @media (max-width: 520px) {
            .kpa-ds-panel-body {
                padding: 0.8rem;
            }

            .kpa-ds-versions {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .kpa-ds-levels {
                grid-template-columns: 1fr;
            }

            .kpa-ds-item-name,
            .kpa-ds-option-row .kpa-ds-item-name {
                font-size: 0.86rem;
                line-height: 1.45;
            }

            .kpa-ds-item-desc {
                line-height: 1.5;
            }
        }
    </style>

    <div class="kpa-ds-steps">
        <span class="kpa-ds-step {{ $version ? 'is-done' : '' }}"><i>۱</i> انتخاب نسخه</span>
        <span class="kpa-ds-step-sep"><i class="fas fa-angle-left"></i></span>
        <span class="kpa-ds-step {{ $plan ? 'is-done' : '' }}"><i>۲</i> انتخاب سطح</span>
        <span class="kpa-ds-step-sep"><i class="fas fa-angle-left"></i></span>
        <span class="kpa-ds-step {{ !empty($calculation['module_ids']) ? 'is-done' : '' }}"><i>۳</i> زیرسیستم‌ها</span>
        <span class="kpa-ds-step-sep"><i class="fas fa-angle-left"></i></span>
        <span class="kpa-ds-step"><i>۴</i> امکانات و خدمات</span>
    </div>

    @if(isset($validationErrors['general']))
        <div class="kpa-ds-alert"><i class="fas fa-circle-exclamation"></i><span>{{ $validationErrors['general'] }}</span></div>
    @endif

    <div class="kpa-ds-grid">
        <div class="kpa-ds-main">
            @if ($versions->count() > 0)
                <section class="kpa-ds-panel">
                    <div class="kpa-ds-panel-head">
                        <span class="kpa-ds-panel-title"><i class="fas fa-store"></i> نسخه نرم‌افزار</span>
                        <span class="kpa-ds-panel-hint">نسخه متناسب با حوزه کسب‌وکار خود را انتخاب کنید</span>
                    </div>
                    <div class="kpa-ds-panel-body">
                        <div class="kpa-ds-versions">
                            @foreach ($versions as $v)
                                @php $versionThumb = $v->heroImageUrl(); @endphp
                                <button type="button"
                                        wire:key="version-{{ $v->id }}"
                                        class="kpa-ds-version {{ (int) $v->id === (int) $productId ? 'is-active' : '' }}"
                                        wire:click="switchVersion({{ $v->id }})">
                                    @if ($versionThumb)
                                        <img class="kpa-ds-version__thumb" src="{{ $versionThumb }}" alt="" loading="lazy">
                                    @endif
                                    {{ $v->name }}
                                    <small>{{ $v->short_description }}</small>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            @if ($plans->count() > 0)
                <section class="kpa-ds-panel">
                    <div class="kpa-ds-panel-head">
                        <span class="kpa-ds-panel-title"><i class="fas fa-layer-group"></i> سطح نرم‌افزار</span>
                        <span class="kpa-ds-panel-hint">{{ $version?->name }}</span>
                    </div>
                    <div class="kpa-ds-panel-body">
                        <div class="kpa-ds-levels">
                            @foreach ($plans as $levelPlan)
                                <button type="button"
                                        wire:key="plan-{{ $levelPlan->id }}"
                                        class="kpa-ds-level {{ (int) $levelPlan->id === (int) $planId ? 'is-active' : '' }}"
                                        wire:click="switchPlan({{ $levelPlan->id }})">
                                    <span class="kpa-ds-level-name">
                                        <span>{{ $levelPlan->level ?: $levelPlan->name }}</span>
                                        <span class="kpa-ds-level-check"><i class="fas fa-check"></i></span>
                                    </span>
                                    <span class="kpa-ds-level-desc">{{ $levelPlan->description ?: ($levelPlan->badge ?: 'نسخه '.$version?->name) }}</span>
                                    <span class="kpa-ds-level-price">
                                        {{ number_format((float) $levelPlan->base_price, 0) }}
                                        <small>{{ $levelPlan->currency }}</small>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            @if (isset($validationErrors['module_selection']))
                <div class="kpa-ds-alert"><i class="fas fa-circle-exclamation"></i><span>{{ $validationErrors['module_selection'][0] }}</span></div>
            @endif

            @foreach ($groupedModules as $category => $categoryModules)
                <section class="kpa-ds-panel" wire:key="cat-{{ $category }}">
                    <div class="kpa-ds-panel-head">
                        <span class="kpa-ds-panel-title">
                            <i class="fas {{ $category === 'addon' ? 'fa-screwdriver-wrench' : 'fa-puzzle-piece' }}"></i>
                            {{ $category === 'addon' ? 'خدمات نصب و آموزش' : ($category === 'system' ? 'سیستم‌ها' : 'زیرسیستم‌های تکمیلی') }}
                        </span>
                        <span class="kpa-ds-panel-hint">{{ count($categoryModules) }} مورد</span>
                    </div>
                    <div class="kpa-ds-panel-body">
                        <div class="kpa-ds-items">
                            @foreach ($categoryModules as $module)
                                @php
                                    $isSelected = isset($selectedModules[$module->id]);
                                    $isRequired = (bool) $module->is_required;
                                @endphp
                                <div wire:key="module-{{ $module->id }}"
                                     class="kpa-ds-item {{ $isSelected ? 'is-selected' : '' }} {{ $isRequired ? 'is-required' : '' }}"
                                     tabindex="0"
                                     role="checkbox"
                                     aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                                     wire:click="toggleModule({{ $module->id }})"
                                     wire:keydown.enter="toggleModule({{ $module->id }})"
                                     wire:keydown.space.prevent="toggleModule({{ $module->id }})">
                                    <span class="kpa-ds-item-check"><i class="fas fa-check"></i></span>
                                    <span class="kpa-ds-item-main">
                                        <span class="kpa-ds-item-name">{{ $module->name }}</span>
                                        @if ($module->description)
                                            <span class="kpa-ds-item-desc">{{ $module->description }}</span>
                                        @endif
                                    </span>
                                    @if ($isRequired)
                                        <span class="kpa-ds-item-note">موجود در این سطح</span>
                                    @endif
                                    <span class="kpa-ds-item-price">
                                        {{ number_format((float) $module->price, 0) }}
                                        <small>{{ $plan?->currency }}</small>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endforeach

            @if ($options->count() > 0)
                <section class="kpa-ds-panel">
                    <div class="kpa-ds-panel-head">
                        <span class="kpa-ds-panel-title"><i class="fas fa-sliders"></i> امکانات قابل افزایش</span>
                        <span class="kpa-ds-panel-hint">مبالغ به‌صورت خودکار محاسبه می‌شوند</span>
                    </div>
                    <div class="kpa-ds-panel-body">
                        <div class="kpa-ds-option-list">
                            @foreach ($options as $option)
                                @php
                                    $qty = (int) ($optionQuantities[$option->id] ?? 0);
                                    $available = ! $option->required_module_id || isset($selectedModules[$option->required_module_id]);
                                    $unitPrice = $available && $qty > 0
                                        ? (float) ($calculation['option_details'][$option->id]['unit_price'] ?? $option->unit_price)
                                        : (float) $option->unit_price;
                                @endphp
                                <div wire:key="option-{{ $option->id }}"
                                     class="kpa-ds-option-row {{ $available ? '' : 'is-locked' }}">
                                    <div class="kpa-ds-item-main">
                                        <span class="kpa-ds-item-name">{{ $option->name }}</span>
                                        @if ($option->description)
                                            <span class="kpa-ds-item-desc">{{ $option->description }}</span>
                                        @endif
                                    </div>
                                    <div class="kpa-ds-option-meta">
                                        <span class="kpa-ds-item-price">
                                            {{ number_format($unitPrice, 0) }}
                                            <small>{{ $plan?->currency }} / {{ $option->unit_label }}</small>
                                        </span>
                                        @if (! $available)
                                            <span class="kpa-ds-item-note">
                                                نیازمند: {{ $modulesById->get($option->required_module_id)?->name }}
                                            </span>
                                        @else
                                            <span class="kpa-ds-qty">
                                                <button type="button"
                                                        wire:click="decrementOption({{ $option->id }})"
                                                        wire:loading.attr="disabled"
                                                        @disabled($qty <= (int) $option->min_quantity) aria-label="کاهش">−</button>
                                                <output>{{ $qty }}</output>
                                                <button type="button"
                                                        wire:click="incrementOption({{ $option->id }})"
                                                        wire:loading.attr="disabled"
                                                        @disabled($qty >= (int) $option->max_quantity) aria-label="افزایش">+</button>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
        </div>

        <aside class="kpa-ds-summary">
            <div class="kpa-ds-summary-head"><i class="fas fa-receipt"></i> خلاصه و جمع کل</div>
            <div class="kpa-ds-summary-body">
                @if (empty($calculation))
                    <p class="kpa-ds-empty">برای مشاهده قیمت، نسخه و سطح را انتخاب کنید.</p>
                @else
                    @foreach ($calculation['items'] as $item)
                        <div class="kpa-ds-line" wire:key="line-{{ $loop->index }}-{{ $item['type'] }}-{{ $item['id'] ?? 0 }}">
                            <span>{{ $item['name'] }}@if((int) $item['quantity'] > 1) <small style="color:var(--ds-muted)">× {{ $item['quantity'] }}</small>@endif</span>
                            <strong>{{ number_format((float) $item['line_total'], 0) }} <small>{{ $calculation['currency'] }}</small></strong>
                        </div>
                    @endforeach
                @endif
            </div>

            <div class="kpa-ds-totals">
                @if (!empty($calculation))
                    @if ((float) ($calculation['promotion_discount'] ?? 0) > 0)
                        <div class="kpa-ds-line">
                            <span>تخفیف پروموشن</span>
                            <strong style="color: var(--ds-danger)">−{{ number_format((float) $calculation['promotion_discount'], 0) }} <small>{{ $calculation['currency'] }}</small></strong>
                        </div>
                    @endif
                    @if ((float) ($calculation['concurrent_discount'] ?? 0) > 0)
                        <div class="kpa-ds-line">
                            <span>{{ $plan?->concurrent_discount_label ?: 'تخفیف خرید همزمان' }}</span>
                            <strong style="color: var(--ds-danger)">−{{ number_format((float) $calculation['concurrent_discount'], 0) }} <small>{{ $calculation['currency'] }}</small></strong>
                        </div>
                    @endif
                    <div class="kpa-ds-line">
                        <span>مالیات و عوارض@if(isset($calculation['tax_rate'])) <small>({{ $calculation['tax_rate']['name'] }})</small>@endif</span>
                        <strong>{{ number_format((float) $calculation['tax_amount'], 0) }} <small>{{ $calculation['currency'] }}</small></strong>
                    </div>
                    <div class="kpa-ds-grand">
                        <span>جمع کل قابل پرداخت</span>
                        <strong>{{ number_format((float) $calculation['total'], 0) }} <small>{{ $calculation['currency'] }}</small></strong>
                    </div>
                @else
                    <div class="kpa-ds-empty">—</div>
                @endif
                <p class="kpa-ds-note">
                    قیمت‌ها بر اساس تعرفه‌های اعلامی شرکت محاسبه می‌شوند. هزینه دریافت سایر خدمات از نماینده به‌ازای هر ساعت مطابق تعرفه نمایندگی است و هزینه ایاب و ذهاب خارج از شهر بر عهده مشتری است.
                </p>
                <button type="button"
                        class="kpa-ds-cta"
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
                    <a href="{{ route('contact') }}" class="kpa-ds-cta kpa-ds-cta--outline">
                        <i class="fas fa-headset"></i> درخواست مشاوره خرید
                    </a>

                    @include('livewire.public.partials.instant-proforma-form', ['variant' => 'dasht'])
                @endif
            </div>
        </aside>
    </div>

    <div class="kpa-ds-mobile-spacer"></div>

    @if ($showPrerequisiteModal)
        <div class="kpa-ds-modal-backdrop" wire:click="closePrerequisiteModal">
            <div class="kpa-ds-modal" wire:click.stop role="dialog" aria-modal="true">
                <h4>{{ $prerequisiteModalTitle }}</h4>
                <p>{{ $prerequisiteMessage }}</p>
                <button type="button" wire:click="closePrerequisiteModal">متوجه شدم</button>
            </div>
        </div>
    @endif
</div>
