@include('livewire.public.shop.partials.shop-assets')

<div>
{{-- Mobile app cart (≤767) --}}
<div class="kpa-app-cart md:hidden">
    <div class="kpa-app-cart__steps" aria-label="مراحل خرید">
        <span class="is-current">سبد خرید</span>
        <span>›</span>
        <span>بررسی و ارسال</span>
        <span>›</span>
        <span>پرداخت</span>
    </div>

    <div class="kpa-app-cart__tabs" role="tablist">
        <button type="button" class="kpa-app-cart__tab is-active" role="tab" aria-selected="true">سبد خرید شما</button>
        <a href="{{ route('account.wishlist') }}" class="kpa-app-cart__tab" role="tab" aria-selected="false" @guest onclick="event.preventDefault(); window.location='{{ route('login') }}';" @endguest>خرید بعدی</a>
    </div>

    <div class="kpa-app-cart__tip">
        <span class="kpa-app-cart__tip-icon"><i class="fas fa-truck"></i></span>
        <div>
            <strong>ارسال و پشتیبانی تخصصی</strong>
            <p>پس از ثبت سفارش سخت‌افزار، موجودی و قیمت از سرور تأیید می‌شود و تیم کویر پرداز ارگ پیگیری می‌کند.</p>
        </div>
    </div>

    @if ($cart->items->isEmpty())
        <div class="kpa-app-cart__empty">
            <div class="kpa-app-cart__empty-art" aria-hidden="true"><i class="fas fa-shopping-bag"></i></div>
            <h2>سبد خرید شما خالی است!</h2>
            <p>در حال حاضر هیچ کالایی برای خرید انتخاب نشده است</p>
            <a href="{{ route('shop.index') }}" class="kpa-btn kpa-btn--primary">مشاهده فروشگاه</a>
        </div>
    @else
        <div class="kpa-app-cart-list">
            @foreach ($cart->items as $item)
                @php
                    $unit = app(\Packages\Store\Services\StorePricingService::class)->unitPriceFor($item->product, $item->variation);
                    $line = bcmul($unit, (string) $item->quantity, 2);
                @endphp
                <article class="kpa-app-cart-card" wire:key="cart-m-{{ $item->id }}">
                    <div class="kpa-app-cart-card__media">
                        @if ($item->product?->primaryImage)
                            <img src="{{ asset('storage/'.$item->product->primaryImage->path) }}" alt="">
                        @else
                            <i class="fas fa-microchip"></i>
                        @endif
                    </div>
                    <div class="kpa-app-cart-card__body">
                        <a href="{{ route('shop.product', $item->product->slug) }}">{{ $item->product->name }}</a>
                        @if ($item->variation)
                            <small>{{ $item->variation->label }}</small>
                        @endif
                        <strong>{{ number_format((float) $line) }} تومان</strong>
                        <div class="kpa-app-cart-card__row">
                            <div class="kpa-app-qty">
                                <button type="button" wire:click="updateQty({{ $item->id }}, {{ max(1, $item->quantity - 1) }})" aria-label="کاهش">−</button>
                                <span>{{ $item->quantity }}</span>
                                <button type="button" wire:click="updateQty({{ $item->id }}, {{ $item->quantity + 1 }})" aria-label="افزایش">+</button>
                            </div>
                            <button type="button" class="kpa-app-cart-remove" wire:click="remove({{ $item->id }})">حذف</button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="kps-cart-foot kpa-app-cart-foot">
            <div class="kps-cart-total">جمع: {{ number_format((float) $totals['subtotal']) }} تومان</div>
            <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:.65rem">
                <a href="{{ route('shop.index') }}" class="kpa-btn kpa-btn--outline">ادامه خرید</a>
                <a href="{{ route('shop.checkout') }}" class="kpa-btn kpa-btn--gold">
                    <i class="fas fa-credit-card"></i> ادامه تسویه
                </a>
            </div>
        </div>
    @endif
</div>

{{-- Desktop cart --}}
<div class="kpa-page hidden md:block">
    <x-public.ui.page-hero
        eyebrow="سبد خرید"
        title="بررسی اقلام قبل از تسویه"
        lead="موجودی و قیمت‌ها هنگام ثبت سفارش از سرور تأیید می‌شوند."
    />

    <div class="kpa-container kps-page">
    <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('home') }}">خانه</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.index') }}">سخت‌افزار</a>
        <span class="sep">/</span>
        <span class="current">سبد خرید</span>
    </nav>

    @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'cart'])

    @if (session('success'))
        <div class="kps-flash ok"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif

    @if ($cart->items->isEmpty())
        <div class="kps-empty">
            <i class="fas fa-shopping-basket"></i>
            سبد خرید خالی است.
            <div class="mt-3">
                <a href="{{ route('shop.index') }}" class="kpa-btn kpa-btn--primary kpa-btn--sm">بازگشت به سخت‌افزار</a>
            </div>
        </div>
    @else
        <div class="kps-cart-table-wrap">
            <table class="kps-table">
                <thead>
                    <tr>
                        <th>محصول</th>
                        <th>قیمت واحد</th>
                        <th>تعداد</th>
                        <th>جمع</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cart->items as $item)
                        @php
                            $unit = app(\Packages\Store\Services\StorePricingService::class)->unitPriceFor($item->product, $item->variation);
                            $line = bcmul($unit, (string) $item->quantity, 2);
                        @endphp
                        <tr wire:key="cart-item-{{ $item->id }}">
                            <td>
                                <div class="kps-cart-item">
                                    @if ($item->product?->primaryImage)
                                        <img src="{{ asset('storage/'.$item->product->primaryImage->path) }}" alt="" width="56" height="56">
                                    @else
                                        <span class="kps-cart-thumb" style="display:grid;place-items:center;color:var(--kpa-green)"><i class="fas fa-microchip"></i></span>
                                    @endif
                                    <div>
                                        <a href="{{ route('shop.product', $item->product->slug) }}">{{ $item->product->name }}</a>
                                        @if ($item->variation)
                                            <div style="font-size:.82rem;color:var(--kpa-muted)">{{ $item->variation->label }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>{{ number_format((float) $unit) }}</td>
                            <td>
                                <input type="number" min="1" class="kpa-input kps-qty" value="{{ $item->quantity }}"
                                       wire:change="updateQty({{ $item->id }}, $event.target.value)" aria-label="تعداد">
                            </td>
                            <td style="font-weight:700">{{ number_format((float) $line) }}</td>
                            <td>
                                <button type="button" class="kpa-btn kpa-btn--ghost kpa-btn--sm" wire:click="remove({{ $item->id }})">
                                    حذف
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="kps-cart-foot">
            <div class="kps-cart-total">جمع: {{ number_format((float) $totals['subtotal']) }} تومان</div>
            <div style="display:flex;gap:.6rem;flex-wrap:wrap">
                <a href="{{ route('shop.index') }}" class="kpa-btn kpa-btn--outline">ادامه خرید</a>
                <a href="{{ route('shop.checkout') }}" class="kpa-btn kpa-btn--gold">
                    <i class="fas fa-credit-card"></i> ادامه تسویه
                </a>
            </div>
        </div>
    @endif
    </div>
</div>
</div>
