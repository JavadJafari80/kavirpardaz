<div class="kpa-cfg">
    <style>
        /* ===== Pricing configurator — scoped (kpa-cfg) ===== */
        .kpa-cfg {
            --cfg-green: #076E57;
            --cfg-green-dark: #042530;
            --cfg-green-soft: #EDF4F0;
            --cfg-gold: #93B029;
            --cfg-gold-light: #B2D235;
            --cfg-gold-deep: #8A6B2E;
            --cfg-line: #E5E9E4;
            --cfg-line-strong: #D3DACF;
            --cfg-muted: #454C59;
            --cfg-text: #13141C;
            --cfg-bg: #F7FBF9;
            --cfg-danger: #B3261E;
        }

        .kpa-cfg-card {
            background: #fff;
            border: 1px solid var(--cfg-line);
            border-radius: 1rem;
            box-shadow: 0 2px 10px -4px rgb(32 41 35 / 0.08);
        }

        /* Step bar */
        .kp-cfg-stepbar {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .kp-cfg-dot {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.4rem 0.8rem;
            border-radius: 9999px;
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--cfg-muted);
            background: #fff;
            border: 1px solid var(--cfg-line);
        }

        .kp-cfg-dot.active {
            background: var(--cfg-green);
            border-color: var(--cfg-green);
            color: #fff;
        }

        .kp-cfg-dot.done {
            background: var(--cfg-green-soft);
            border-color: #C4D9CE;
            color: var(--cfg-green);
        }

        .kp-cfg-dot .num {
            width: 1.35rem;
            height: 1.35rem;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--cfg-bg);
            font-size: 0.68rem;
            font-variant-numeric: tabular-nums;
        }

        .kp-cfg-dot.active .num { background: rgb(255 255 255 / 0.2); }

        /* Big choice cards */
        .kp-cfg-choice {
            display: block;
            width: 100%;
            text-align: right;
            border: 2px solid var(--cfg-line);
            border-radius: 1rem;
            padding: 1.4rem;
            background: #fff;
            transition: all 0.2s var(--kpa-ease, ease);
            cursor: pointer;
            font-family: inherit;
        }

        .kp-cfg-choice:hover {
            border-color: var(--cfg-line-strong);
            transform: translateY(-2px);
            box-shadow: 0 6px 18px -8px rgb(32 41 35 / 0.12);
        }

        .kp-cfg-choice.active {
            border-color: var(--cfg-green);
            background: #F3F8F6;
        }

        .kp-cfg-choice .icon {
            width: 3rem;
            height: 3rem;
            border-radius: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--cfg-green-soft);
            color: var(--cfg-green);
            font-size: 1.2rem;
            margin-bottom: 0.9rem;
            transition: all 0.2s ease;
        }

        .kp-cfg-choice.active .icon {
            background: var(--cfg-green);
            color: #fff;
        }

        /* Selectable item */
        .kp-cfg-item {
            border: 1px solid var(--cfg-line);
            border-radius: 0.9rem;
            background: #fff;
            transition: all 0.18s ease;
        }

        .kp-cfg-item:hover { border-color: var(--cfg-line-strong); }

        .kp-cfg-item.selected {
            border-color: var(--cfg-green);
            background: #F3F8F6;
        }

        .kp-cfg-check {
            width: 1.4rem;
            height: 1.4rem;
            border-radius: 0.4rem;
            border: 2px solid var(--cfg-line-strong);
            background: #fff;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            flex-shrink: 0;
            transition: all 0.16s ease;
        }

        .kp-cfg-item.selected .kp-cfg-check {
            background: var(--cfg-green);
            border-color: var(--cfg-green);
        }

        /* Quantity stepper */
        .kp-cfg-qty {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            background: #fff;
            border: 1px solid var(--cfg-line-strong);
            border-radius: 0.6rem;
            padding: 0.2rem;
        }

        .kp-cfg-qty button {
            width: 1.7rem;
            height: 1.7rem;
            border: none;
            border-radius: 0.35rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--cfg-green);
            font-size: 0.65rem;
            background: transparent;
            cursor: pointer;
            transition: background 0.14s ease;
        }

        .kp-cfg-qty button:hover { background: var(--cfg-green-soft); }

        .kp-cfg-qty span {
            min-width: 2rem;
            text-align: center;
            font-weight: 800;
            font-size: 0.82rem;
            font-variant-numeric: tabular-nums;
        }

        /* Summary */
        .kp-cfg-summary { position: sticky; top: 1.25rem; }

        .kp-cfg-line {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            font-size: 0.8rem;
            padding: 0.4rem 0;
            border-bottom: 1px dashed var(--cfg-line);
        }

        .kp-cfg-line:last-child { border-bottom: none; }

        .kp-cfg-total {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 1rem;
            font-weight: 800;
            color: var(--cfg-green-dark);
            font-size: 1.05rem;
            border-top: 2px solid #DCE8E2;
            padding-top: 0.8rem;
            margin-top: 0.5rem;
        }

        .kp-cfg-muted {
            color: var(--cfg-muted);
            font-size: 0.8rem;
        }

        .kp-cfg-nav {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }

        .kp-cfg-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.22rem 0.7rem;
            border-radius: 9999px;
            font-size: 0.68rem;
            font-weight: 700;
            background: #FBF4E3;
            color: var(--cfg-gold-deep);
            border: 1px solid #EAD9A6;
        }

        .kp-cfg-section-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 800;
            color: var(--cfg-text);
            font-size: 1rem;
        }

        .kp-cfg-section-title i { color: var(--cfg-gold); }

        @media (max-width: 1024px) {
            .kp-cfg-summary { position: static; }
        }
    </style>

    @if(session('success'))
        <div class="kpa-flash-item kpa-flash-item--success mb-5">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="kpa-flash-item kpa-flash-item--error mb-5">{{ session('error') }}</div>
    @endif

    <!-- Progress card -->
    <div class="kpa-cfg-card p-5 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-lg font-extrabold" style="color: var(--kpa-text);">پیکربندی و محاسبه قیمت</h2>
                <p class="text-xs mt-1" style="color: var(--kpa-muted);">
                    مرحله <span class="kpa-num">{{ $step }}</span> از <span class="kpa-num">{{ \Packages\Pricing\Http\Livewire\Public\PricingConfigurator::TOTAL_STEPS }}</span>
                </p>
            </div>
            <span class="kp-cfg-badge"><i class="fas fa-bolt"></i> محاسبه لحظه‌ای</span>
        </div>

        <div class="w-full rounded-full h-2 overflow-hidden" style="background: var(--kpa-border);">
            <div class="h-2 rounded-full transition-all duration-300" style="width: {{ $stepPercent }}%; background: linear-gradient(90deg, #076E57, #93B029);"></div>
        </div>

        <div class="kp-cfg-stepbar mt-4">
            @for($i = 1; $i <= \Packages\Pricing\Http\Livewire\Public\PricingConfigurator::TOTAL_STEPS; $i++)
                <div class="kp-cfg-dot {{ $step === $i ? 'active' : ($step > $i ? 'done' : '') }}">
                    <span class="num">
                        @if($step > $i)
                            <i class="fas fa-check text-[9px]"></i>
                        @else
                            {{ $i }}
                        @endif
                    </span>
                    <span class="hidden sm:inline">
                        @switch($i)
                            @case(1) نوع خرید @break
                            @case(2) محصولات @break
                            @case(3) بسته‌ها @break
                            @case(4) سیستم‌ها @break
                            @case(5) امکانات @break
                            @case(6) بررسی نهایی @break
                        @endswitch
                    </span>
                </div>
            @endfor
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 space-y-6">

            @if($step === 1)
                <!-- Step 1: purchase type -->
                <div class="kpa-cfg-card p-6">
                    <div class="mb-5">
                        <div class="kp-cfg-section-title"><i class="fas fa-bullseye"></i> نوع خرید خود را انتخاب کنید</div>
                        <p class="kp-cfg-muted mt-1">این انتخاب به ما کمک می‌کند پیشنهاد قیمت را دقیق‌تر تنظیم کنیم.</p>
                    </div>

                    <div class="grid md:grid-cols-2 gap-4">
                        <button type="button" wire:click="selectPurchaseType('new')"
                                class="kp-cfg-choice {{ $purchaseType === 'new' ? 'active' : '' }}">
                            <div class="icon"><i class="fas fa-rocket"></i></div>
                            <div class="font-extrabold text-base mb-1" style="color: var(--kpa-text);">خرید جدید</div>
                            <div class="text-sm leading-7" style="color: var(--kpa-muted);">نصب و راه‌اندازی نرم‌افزار حسابداری برای اولین بار</div>
                        </button>

                        <button type="button" wire:click="selectPurchaseType('existing')"
                                class="kp-cfg-choice {{ $purchaseType === 'existing' ? 'active' : '' }}">
                            <div class="icon"><i class="fas fa-puzzle-piece"></i></div>
                            <div class="font-extrabold text-base mb-1" style="color: var(--kpa-text);">تکمیل بسته موجود</div>
                            <div class="text-sm leading-7" style="color: var(--kpa-muted);">افزودن ماژول و امکانات به سامانه فعلی شما</div>
                        </button>
                    </div>

                    @if(isset($validationErrors['purchaseType']))
                        <p class="mt-4 text-sm" style="color: var(--cfg-danger);">{{ is_array($validationErrors['purchaseType']) ? $validationErrors['purchaseType'][0] : $validationErrors['purchaseType'] }}</p>
                    @endif

                    <div class="kp-cfg-nav">
                        <span></span>
                        <button type="button" wire:click="nextStep" class="kpa-btn kpa-btn--primary" wire:loading.attr="disabled">
                            ادامه <i class="fas fa-arrow-left"></i>
                        </button>
                    </div>
                </div>

            @elseif($step === 2)
                <!-- Step 2: products -->
                <div class="kpa-cfg-card p-6">
                    <div class="mb-5">
                        <div class="kp-cfg-section-title"><i class="fas fa-cubes"></i> محصولات مورد نیاز خود را انتخاب کنید</div>
                        <p class="kp-cfg-muted mt-1">می‌توانید چند محصول را همزمان انتخاب و تعداد هرکدام را مشخص کنید.</p>
                    </div>

                    @if($availableProducts->isEmpty())
                        <div class="kpa-empty">
                            <span class="icon"><i class="fas fa-box-open"></i></span>
                            <h3>محصولی برای انتخاب وجود ندارد</h3>
                            <p>در حال حاضر محصولی برای پیکربندی تعریف نشده است.</p>
                        </div>
                    @else
                        <div class="grid md:grid-cols-2 gap-3">
                            @foreach($availableProducts as $product)
                                @php
                                    $isSelected = isset($selectedProducts[$product->id]);
                                    $qty = $productQuantities[$product->id] ?? 1;
                                    $price = $product->currentPrice?->amount ?? $product->base_price;
                                @endphp
                                <div class="kp-cfg-item p-4 {{ $isSelected ? 'selected' : '' }}">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-start gap-3 cursor-pointer flex-1" wire:click="toggleProduct({{ $product->id }})">
                                            <div class="kp-cfg-check">
                                                @if($isSelected)<i class="fas fa-check"></i>@endif
                                            </div>
                                            <div>
                                                <div class="font-extrabold text-sm leading-6" style="color: var(--kpa-text);">{{ $product->name }}</div>
                                                <div class="text-xs mt-0.5" style="color: var(--kpa-muted);">{{ $product->getTypeLabel() }}</div>
                                                <div class="text-sm font-extrabold mt-2 kpa-price">{{ number_format((float) $price, 0) }} تومان</div>
                                            </div>
                                        </div>

                                        @if($isSelected)
                                            <div class="kp-cfg-qty" wire:click.stop>
                                                <button type="button" aria-label="کاهش تعداد" wire:click="updateQuantity({{ $product->id }}, {{ $qty - 1 }})"><i class="fas fa-minus"></i></button>
                                                <span>{{ $qty }}</span>
                                                <button type="button" aria-label="افزایش تعداد" wire:click="updateQuantity({{ $product->id }}, {{ $qty + 1 }})"><i class="fas fa-plus"></i></button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if(isset($validationErrors['products']))
                        <p class="mt-3 text-sm" style="color: var(--cfg-danger);">{{ is_array($validationErrors['products']) ? $validationErrors['products'][0] : $validationErrors['products'] }}</p>
                    @endif

                    <div class="kp-cfg-nav">
                        <button type="button" wire:click="prevStep" class="kpa-btn kpa-btn--ghost">مرحله قبل</button>
                        <button type="button" wire:click="nextStep" class="kpa-btn kpa-btn--primary">ادامه <i class="fas fa-arrow-left"></i></button>
                    </div>
                </div>

            @elseif($step === 3)
                <!-- Step 3: packages -->
                <div class="kpa-cfg-card p-6">
                    <div class="mb-5">
                        <div class="kp-cfg-section-title"><i class="fas fa-layer-group"></i> بسته و پکیج مناسب را انتخاب کنید</div>
                        <p class="kp-cfg-muted mt-1">بسته‌های آماده برای پیکربندی سریع‌تر و اقتصادی‌تر.</p>
                    </div>

                    @if($availablePackages->isEmpty())
                        <div class="kpa-empty">
                            <span class="icon"><i class="fas fa-layer-group"></i></span>
                            <h3>بسته‌ای تعریف نشده است</h3>
                            <p>این مرحله اختیاری است؛ می‌توانید به مرحله بعد بروید.</p>
                        </div>
                    @else
                        <div class="grid md:grid-cols-2 gap-3">
                            @foreach($availablePackages as $package)
                                @php
                                    $isPackageSelected = isset($selectedPackages[$package->id]);
                                    $packagePrice = (float) ($package->price ?? 0);
                                @endphp
                                <div class="kp-cfg-item p-4 flex flex-col {{ $isPackageSelected ? 'selected' : '' }}">
                                    <div class="flex items-start justify-between gap-2 mb-2">
                                        <div class="font-extrabold text-sm" style="color: var(--kpa-text);">{{ $package->name }}</div>
                                        @if($packagePrice > 0)
                                            <span class="text-sm font-extrabold whitespace-nowrap kpa-price">{{ number_format($packagePrice, 0) }} تومان</span>
                                        @endif
                                    </div>
                                    @if($package->description)
                                        <p class="text-xs leading-6 mb-3 flex-1" style="color: var(--kpa-muted);">{{ $package->description }}</p>
                                    @endif
                                    <button type="button" wire:click="togglePackage({{ $package->id }})"
                                            class="kpa-btn kpa-btn--sm mt-auto {{ $isPackageSelected ? 'kpa-btn--primary' : 'kpa-btn--outline' }}">
                                        {{ $isPackageSelected ? 'حذف بسته' : 'انتخاب بسته' }}
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="kp-cfg-nav">
                        <button type="button" wire:click="prevStep" class="kpa-btn kpa-btn--ghost">مرحله قبل</button>
                        <button type="button" wire:click="nextStep" class="kpa-btn kpa-btn--primary">ادامه <i class="fas fa-arrow-left"></i></button>
                    </div>
                </div>

            @elseif($step === 4)
                <!-- Step 4: systems -->
                <div class="kpa-cfg-card p-6">
                    <div class="mb-5">
                        <div class="kp-cfg-section-title"><i class="fas fa-server"></i> سیستم‌ها و زیرسیستم‌ها</div>
                        <p class="kp-cfg-muted mt-1">این موارد بر اساس محصولات انتخاب‌شده و وابستگی‌هایشان نمایش داده می‌شوند.</p>
                    </div>

                    @php
                        $systemProducts = $availableProducts->whereIn('type', [\Packages\Catalog\Models\Product::TYPE_SYSTEM, \Packages\Catalog\Models\Product::TYPE_SUBSYSTEM]);
                    @endphp

                    @if($systemProducts->isEmpty())
                        <div class="kpa-empty">
                            <span class="icon"><i class="fas fa-server"></i></span>
                            <h3>سیستم یا زیرسیستم تعریف نشده است</h3>
                            <p>می‌توانید به مرحله بعد بروید.</p>
                        </div>
                    @else
                        <div class="space-y-2">
                            @foreach($systemProducts as $product)
                                <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-white" style="border: 1px solid var(--kpa-border);">
                                    <div>
                                        <div class="font-extrabold text-sm" style="color: var(--kpa-text);">{{ $product->name }}</div>
                                        <div class="text-xs mt-0.5" style="color: var(--kpa-muted);">{{ $product->getTypeLabel() }}</div>
                                        @if($product->short_description)
                                            <p class="text-xs mt-1 leading-6" style="color: var(--kpa-muted);">{{ $product->short_description }}</p>
                                        @endif
                                    </div>
                                    <span class="kpa-badge {{ isset($selectedProducts[$product->id]) ? 'kpa-badge--green' : 'kpa-badge--muted' }} whitespace-nowrap">
                                        {{ isset($selectedProducts[$product->id]) ? 'انتخاب شده' : 'قابل افزودن' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="kp-cfg-nav">
                        <button type="button" wire:click="prevStep" class="kpa-btn kpa-btn--ghost">مرحله قبل</button>
                        <button type="button" wire:click="nextStep" class="kpa-btn kpa-btn--primary">ادامه <i class="fas fa-arrow-left"></i></button>
                    </div>
                </div>

            @elseif($step === 5)
                <!-- Step 5: optional features -->
                <div class="kpa-cfg-card p-6">
                    <div class="mb-5">
                        <div class="kp-cfg-section-title"><i class="fas fa-puzzle-piece"></i> ویژگی‌های اختیاری</div>
                        <p class="kp-cfg-muted mt-1">امکانات تکمیلی برای افزایش کارایی سامانه شما.</p>
                    </div>

                    @if($availableOptionalFeatures->isEmpty())
                        <div class="kpa-empty">
                            <span class="icon"><i class="fas fa-puzzle-piece"></i></span>
                            <h3>ویژگی اختیاری تعریف نشده است</h3>
                            <p>این مرحله اختیاری است؛ می‌توانید به بررسی نهایی بروید.</p>
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach($availableOptionalFeatures as $feature)
                                @php
                                    $isSelected = isset($selectedOptionalFeatures[$feature->id]);
                                    $qty = $selectedOptionalFeatures[$feature->id] ?? 1;
                                    $price = $feature->currentPrice?->amount ?? $feature->base_price;
                                @endphp
                                <div class="kp-cfg-item p-4 flex items-center justify-between gap-3 {{ $isSelected ? 'selected' : '' }}">
                                    <div class="flex items-center gap-3 cursor-pointer flex-1" wire:click="toggleOptionalFeature({{ $feature->id }})">
                                        <div class="kp-cfg-check">
                                            @if($isSelected)<i class="fas fa-check"></i>@endif
                                        </div>
                                        <div>
                                            <div class="font-extrabold text-sm" style="color: var(--kpa-text);">{{ $feature->name }}</div>
                                            <div class="text-xs mt-0.5 kpa-price">{{ number_format((float) $price, 0) }} تومان</div>
                                        </div>
                                    </div>

                                    @if($isSelected)
                                        <div class="kp-cfg-qty" wire:click.stop>
                                            <button type="button" aria-label="کاهش تعداد" wire:click="updateOptionalQuantity({{ $feature->id }}, {{ $qty - 1 }})"><i class="fas fa-minus"></i></button>
                                            <span>{{ $qty }}</span>
                                            <button type="button" aria-label="افزایش تعداد" wire:click="updateOptionalQuantity({{ $feature->id }}, {{ $qty + 1 }})"><i class="fas fa-plus"></i></button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="kp-cfg-nav">
                        <button type="button" wire:click="prevStep" class="kpa-btn kpa-btn--ghost">مرحله قبل</button>
                        <button type="button" wire:click="nextStep" class="kpa-btn kpa-btn--primary">بررسی نهایی <i class="fas fa-arrow-left"></i></button>
                    </div>
                </div>

            @elseif($step === 6)
                <!-- Step 6: review & contact info -->
                <div class="kpa-cfg-card p-6">
                    <div class="mb-5">
                        <div class="kp-cfg-section-title"><i class="fas fa-clipboard-check"></i> بازبینی و تکمیل اطلاعات</div>
                        <p class="kp-cfg-muted mt-1">انتخاب‌ها را بررسی و اطلاعات تماس خود را وارد کنید.</p>
                    </div>

                    <div class="mb-6">
                        <h4 class="font-extrabold text-sm mb-3" style="color: var(--kpa-text);">محصولات انتخاب‌شده</h4>
                        @if($selectedProductsCollection->isEmpty())
                            <div class="text-center py-8 rounded-xl text-sm" style="border: 1px dashed var(--kpa-border-strong); color: var(--kpa-muted);">
                                هیچ محصولی انتخاب نشده است.
                            </div>
                        @else
                            <div class="space-y-2">
                                @foreach($selectedProductsCollection as $item)
                                    @php
                                        $product = $item['product'];
                                        $qty = $item['quantity'];
                                        $linePrice = ((float) ($product->currentPrice?->amount ?? $product->base_price)) * $qty;
                                    @endphp
                                    <div class="flex items-center justify-between p-3 rounded-xl" style="background: var(--kpa-bg);">
                                        <div>
                                            <div class="font-extrabold text-sm" style="color: var(--kpa-text);">{{ $product->name }}</div>
                                            <div class="text-xs" style="color: var(--kpa-muted);">تعداد: <span class="kpa-num">{{ $qty }}</span></div>
                                        </div>
                                        <div class="text-sm font-extrabold kpa-price kpa-num">{{ number_format($linePrice, 0) }} تومان</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="grid md:grid-cols-2 gap-4 mb-5">
                        <div>
                            <label class="kpa-label" for="cfg-discount">کد تخفیف</label>
                            <div class="flex gap-2">
                                <input id="cfg-discount" type="text" wire:model="discountCode" wire:keydown.enter="recalculate"
                                       placeholder="کد تخفیف را وارد کنید"
                                       class="kpa-input @error('discount_code') is-invalid @enderror">
                                <button type="button" wire:click="recalculate" class="kpa-btn kpa-btn--ghost whitespace-nowrap">اعمال</button>
                            </div>
                            @if(isset($validationErrors['discount_code']))
                                <p class="kpa-error">{{ is_array($validationErrors['discount_code']) ? $validationErrors['discount_code'][0] : $validationErrors['discount_code'] }}</p>
                            @endif
                        </div>
                        <div>
                            <label class="kpa-label" for="cfg-tax">نرخ مالیات</label>
                            <select id="cfg-tax" wire:model.live="taxRateId" class="kpa-select">
                                <option value="">بدون مالیات</option>
                                @foreach($availableTaxRates as $taxRate)
                                    <option value="{{ $taxRate->id }}">{{ $taxRate->name }} ({{ $taxRate->rate }}%)</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="border-t pt-5" style="border-color: var(--kpa-border);">
                        <h4 class="font-extrabold text-sm mb-4" style="color: var(--kpa-text);">اطلاعات تماس</h4>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="kpa-label" for="cfg-name">نام و نام خانوادگی <span class="req" style="color: var(--cfg-danger);">*</span></label>
                                <input id="cfg-name" type="text" wire:model="customerName" placeholder="نام شما" class="kpa-input @error('customerName') is-invalid @enderror">
                                @error('customerName') <p class="kpa-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="kpa-label" for="cfg-phone">شماره تماس <span class="req" style="color: var(--cfg-danger);">*</span></label>
                                <input id="cfg-phone" type="tel" wire:model="customerPhone" placeholder="۰۹۱۲۳۴۵۶۷۸۹" class="kpa-input @error('customerPhone') is-invalid @enderror">
                                @error('customerPhone') <p class="kpa-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="kpa-label" for="cfg-email">پست الکترونیک <span class="req" style="color: var(--cfg-danger);">*</span></label>
                                <input id="cfg-email" type="email" wire:model="customerEmail" placeholder="ایمیل شما" class="kpa-input @error('customerEmail') is-invalid @enderror">
                                @error('customerEmail') <p class="kpa-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    @if(count($validationErrors) > 0)
                        <div class="kpa-alert kpa-alert--error mt-4" role="alert">
                            <i class="fas fa-circle-exclamation"></i>
                            <div class="space-y-1">
                                @foreach($validationErrors as $fieldErrors)
                                    @foreach((array) $fieldErrors as $error)
                                        <div>{{ $error }}</div>
                                    @endforeach
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="kp-cfg-nav">
                        <button type="button" wire:click="prevStep" class="kpa-btn kpa-btn--ghost">مرحله قبل</button>
                        <button type="button" wire:click="submitQuoteRequest" class="kpa-btn kpa-btn--gold" wire:loading.attr="disabled">
                            ثبت درخواست قیمت‌گذاری
                        </button>
                    </div>
                </div>
            @endif

        </div>

        <!-- Summary sidebar -->
        <div class="lg:col-span-4">
            <div class="kp-cfg-summary kpa-cfg-card p-5">
                <h3 class="font-extrabold mb-4 flex items-center gap-2" style="color: var(--kpa-text);">
                    <i class="fas fa-receipt" style="color: var(--kpa-green);"></i> خلاصه سفارش
                </h3>

                @if(empty($calculation) || empty($calculation['items']))
                    <div class="kpa-empty" style="padding: 2rem 1rem;">
                        <span class="icon"><i class="fas fa-cart-shopping"></i></span>
                        <h3 style="font-size: 0.95rem;">هیچ موردی انتخاب نشده است</h3>
                        <p style="margin-bottom: 0;">با انتخاب محصولات، خلاصه قیمت در این قسمت نمایش داده می‌شود.</p>
                    </div>
                @else
                    <div class="mb-3">
                        @foreach($calculation['items'] as $item)
                            <div class="kp-cfg-line">
                                <span style="color: var(--kpa-muted);">
                                    {{ $item['product']->name }}
                                    @if($item['quantity'] > 1)
                                        <span class="text-[10px] kpa-num">× {{ $item['quantity'] }}</span>
                                    @endif
                                </span>
                                <span class="font-extrabold whitespace-nowrap kpa-num" style="color: var(--kpa-text);">{{ number_format((float) $item['line_total'], 0) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="kp-cfg-line" style="color: var(--kpa-muted);">
                        <span>مجموع موقت</span>
                        <span class="kpa-num">{{ number_format((float) $calculation['subtotal'], 0) }} تومان</span>
                    </div>

                    @if((float) $calculation['discount_amount'] > 0)
                        <div class="kp-cfg-line" style="color: var(--cfg-gold-deep); font-weight: 700;">
                            <span>تخفیف</span>
                            <span class="kpa-num">-{{ number_format((float) $calculation['discount_amount'], 0) }} تومان</span>
                        </div>
                    @endif

                    <div class="kp-cfg-line" style="color: var(--kpa-muted);">
                        <span>مالیات و عوارض</span>
                        <span class="kpa-num">{{ number_format((float) $calculation['tax_amount'], 0) }} تومان</span>
                    </div>

                    <div class="kp-cfg-total">
                        <span>مبلغ قابل پرداخت</span>
                        <span class="kpa-num">{{ number_format((float) $calculation['total'], 0) }} <small class="text-xs font-semibold" style="color: var(--kpa-muted);">تومان</small></span>
                    </div>
                @endif

                @if($isCalculating)
                    <div class="flex items-center justify-center gap-2 py-3 text-xs font-semibold" style="color: var(--kpa-green);">
                        <span class="kpa-spinner"></span> در حال محاسبه...
                    </div>
                @endif

                <div class="mt-4 text-[11px] leading-6 border-t pt-4" style="color: var(--kpa-muted); border-color: var(--kpa-border);">
                    قیمت‌ها بر اساس نرخ به‌روز سیستم محاسبه شده‌اند و پس از بررسی تیم فروش تأیید نهایی می‌شوند.
                </div>
            </div>
        </div>
    </div>
</div>
