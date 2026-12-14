@php
    use App\Helpers\FormatHelper;
    $rateLabel = rtrim(rtrim(number_format((float) $quote['tax_rate']['rate'], 2, '.', ''), '0'), '.');
@endphp

<div class="kpa-fixed" dir="rtl">
    <style>
        .kpa-fixed {
            --fx-green: var(--kpa-green, #076E57);
            --fx-green-dark: var(--kpa-green-dark, #042530);
            --fx-gold: var(--kpa-gold, #93B029);
            --fx-border: var(--kpa-border, #E5E9E4);
            --fx-muted: var(--kpa-muted, #758078);
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
            align-items: start;
            margin-top: 0;
            color: var(--kpa-text, #13141C);
            font-family: var(--kpa-font, 'SG Kara', sans-serif);
        }
        .kpa-fixed-card {
            background: #fff;
            border: 1px solid var(--fx-border);
            border-radius: 1rem;
            overflow: hidden;
        }
        .kpa-fixed-buyer {
            margin-top: 1rem;
            padding-top: 0.2rem;
        }
        .kpa-fixed-buyer-title {
            margin-bottom: 0.85rem;
            font-weight: 800;
            color: var(--fx-green-dark);
        }
        .kpa-fixed-card-head {
            padding: 1rem 1.2rem;
            border-bottom: 1px solid var(--fx-border);
            font-weight: 800;
            color: var(--fx-green-dark);
        }
        .kpa-fixed-card-body { padding: 1.2rem; }
        .kpa-fixed-line {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.7rem 0;
            border-bottom: 1px dashed var(--fx-border);
            font-size: 0.92rem;
        }
        .kpa-fixed-line span { color: var(--fx-muted); }
        .kpa-fixed-line strong { color: var(--fx-green-dark); }
        .kpa-fixed-total {
            margin-top: 0.4rem;
            padding: 0.9rem 1rem;
            border-radius: 0.85rem;
            background: var(--kpa-green-soft, #EDF4F0);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }
        .kpa-fixed-total strong {
            font-size: 1.25rem;
            color: var(--fx-green);
        }
        .kpa-fixed-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            margin-bottom: 0.35rem;
        }
        .kpa-fixed-input {
            width: 100%;
            border: 1px solid #D3DACF;
            border-radius: 0.6rem;
            padding: 0.65rem 0.9rem;
            font-size: 0.9rem;
            font-family: inherit;
            background: #fff;
        }
        .kpa-fixed-field { margin-bottom: 0.9rem; }
        .kpa-fixed-error { color: #B3261E; font-size: 0.78rem; margin-top: 0.25rem; }
        .kpa-fixed-buy {
            width: 100%;
            margin-top: 0.4rem;
            border: 0;
            border-radius: 0.8rem;
            padding: 0.85rem 1rem;
            background: var(--fx-green);
            color: #fff;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
        }
        .kpa-fixed-buy:hover { background: var(--fx-green-dark); }
    </style>

    <aside class="kpa-fixed-card kpa-fixed-price">
        <div class="kpa-fixed-card-head">مبلغ قابل پرداخت</div>
        <div class="kpa-fixed-card-body">
            <div class="kpa-fixed-line">
                <span>قیمت پایه</span>
                <strong>{{ FormatHelper::faMoney($quote['base']) }}</strong>
            </div>
            <div class="kpa-fixed-line">
                <span>مالیات ({{ FormatHelper::faNum($rateLabel) }}٪)</span>
                <strong>{{ FormatHelper::faMoney($quote['tax_amount']) }}</strong>
            </div>
            <div class="kpa-fixed-total">
                <span>مبلغ نهایی</span>
                <strong>{{ FormatHelper::faMoney($quote['total']) }}</strong>
            </div>
            @if ($showBuyer)
                <div class="kpa-fixed-buyer">
                    <div class="kpa-fixed-buyer-title">اطلاعات خریدار</div>
                    <div class="kpa-fixed-field">
                        <label class="kpa-fixed-label">نوع خریدار</label>
                        <select wire:model.live="customerType" class="kpa-fixed-input">
                            @foreach($typeLabels as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="kpa-fixed-field">
                        <label class="kpa-fixed-label">نام و نام خانوادگی</label>
                        <input type="text" wire:model="buyerName" class="kpa-fixed-input" autocomplete="name">
                        @error('buyerName') <p class="kpa-fixed-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="kpa-fixed-field">
                        <label class="kpa-fixed-label">موبایل</label>
                        <input type="text" wire:model="buyerMobile" class="kpa-fixed-input" dir="ltr" inputmode="numeric" autocomplete="tel">
                        @error('buyerMobile') <p class="kpa-fixed-error">{{ $message }}</p> @enderror
                    </div>
                    @if($customerType === 'individual')
                        <div class="kpa-fixed-field">
                            <label class="kpa-fixed-label">کد ملی</label>
                            <input type="text" wire:model="buyerNationalId" class="kpa-fixed-input" dir="ltr" inputmode="numeric">
                            @error('buyerNationalId') <p class="kpa-fixed-error">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div class="kpa-fixed-field">
                            <label class="kpa-fixed-label">نام شرکت</label>
                            <input type="text" wire:model="buyerCompany" class="kpa-fixed-input">
                            @error('buyerCompany') <p class="kpa-fixed-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="kpa-fixed-field">
                            <label class="kpa-fixed-label">شناسه ملی شرکت</label>
                            <input type="text" wire:model="buyerCompanyNationalId" class="kpa-fixed-input" dir="ltr">
                            @error('buyerCompanyNationalId') <p class="kpa-fixed-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div class="kpa-fixed-field">
                        <label class="kpa-fixed-label">نشانی</label>
                        <textarea wire:model="buyerAddress" class="kpa-fixed-input" rows="3"></textarea>
                        @error('buyerAddress') <p class="kpa-fixed-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="kpa-fixed-field">
                        <label class="kpa-fixed-label">کد پستی</label>
                        <input type="text" wire:model="buyerPostalCode" class="kpa-fixed-input" dir="ltr" inputmode="numeric">
                        @error('buyerPostalCode') <p class="kpa-fixed-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <button type="button" class="kpa-fixed-buy" wire:click="buy" wire:loading.attr="disabled">
                    خرید و ادامه پرداخت
                </button>
            @else
                <button type="button" class="kpa-fixed-buy" wire:click="openBuyer">
                    خرید
                </button>
            @endif
            <p class="kpa-fixed-error" style="margin-top:0.7rem;color:var(--fx-muted);">
                مبلغ روی سرور محاسبه می‌شود و به انتخاب ماژول یا ماشین‌حساب سپیدار وابسته نیست.
            </p>
        </div>
    </aside>
</div>
