@include('livewire.public.shop.partials.shop-assets')

<div class="kpa-container kps-page">
    <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('home') }}">خانه</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.index') }}">سخت‌افزار</a>
        <span class="sep">/</span>
        <span class="current">سبد خرید</span>
    </nav>

    @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'cart'])

    <section class="kpa-hero" style="margin-bottom:1.5rem;padding:2.25rem 1.5rem">
        <span class="kpa-hero-badge"><i class="fas fa-shopping-basket"></i> سبد خرید</span>
        <h1>بررسی اقلام قبل از تسویه</h1>
        <p>موجودی و قیمت‌ها هنگام ثبت سفارش از سرور تأیید می‌شوند.</p>
    </section>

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
                            $unit = app(\App\Services\Store\StorePricingService::class)->unitPriceFor($item->product, $item->variation);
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
